<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_events\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\dc_events\Controller\EventsController;
use Drupal\dc_events\Hook\EventHooks;
use Drupal\dc_events\Plugin\Block\UpcomingEventsBlock;
use Drupal\field\Entity\FieldConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Veranstaltungen (Inhaltstyp, kommend/vergangen, Block, Formularprüfung).
 *
 */

#[Group('dc_events')]
#[RunTestsInSeparateProcesses]
final class EventsKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'options', 'node', 'block', 'path_alias',
    'datetime', 'datetime_range', 'link', 'file', 'image', 'dc_usergroups', 'dc_events',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installEntitySchema('file');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'dc_usergroups', 'dc_events']);
    $this->container->get('theme_installer')->install(['dc_theme']);
    $this->config('system.theme')->set('default', 'dc_theme')->save();
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('dc_theme'));
    $this->container->get('router.builder')->rebuild();
    $this->container->get('module_handler')->loadInclude('dc_events', 'install');
    Role::create(['id' => 'anonymous', 'label' => 'anon'])->save();
    Role::create(['id' => 'authenticated', 'label' => 'auth'])->save();
    \Drupal\user\Entity\Role::load('anonymous')?->grantPermissions(['access content'])->save();
    \Drupal\user\Entity\Role::load('authenticated')?->grantPermissions(['access content'])->save();
    User::create(['name' => 'anon', 'status' => 0])->save();
    $this->container->get('current_user')->setAccount(User::getAnonymousUser());
  }

  private function event(string $title, string $start, string $end, array $values = []): Node {
    $f = static fn (string $rel): string => gmdate('Y-m-d\TH:i:s', strtotime($rel));
    $node = Node::create($values + [
      'type' => 'event', 'title' => $title, 'status' => 1,
      'field_event_when' => ['value' => $f($start), 'end_value' => $f($end)],
      'field_event_kind' => 'meetup', 'field_event_format' => 'onsite', 'field_event_place' => 'Köln',
      'field_event_body' => ['value' => '<p>Text</p>', 'format' => 'plain_text'],
    ]);
    $node->save();
    return $node;
  }

  private function html(array $build): string {
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  public function testGridIsDefaultAndListViewIsSelectable(): void {
    $this->event('Camp', '+10 days', '+11 days');
    $grid = $this->page();
    $this->assertStringContainsString('events__items--raster', $grid);
    $this->assertStringNotContainsString('events__items--liste', $grid);
    $this->assertMatchesRegularExpression('~topic-tabs__tab is-active"[^>]*>Raster~', $grid);
    $list = $this->page(['ansicht' => 'liste']);
    $this->assertStringContainsString('events__items--liste', $list);
    $this->assertMatchesRegularExpression('~topic-tabs__tab is-active"[^>]*>Liste~', $list);
    $this->assertStringContainsString('/veranstaltungen?ansicht=liste', $grid);
    $past = $this->page(['zeit' => 'vergangen', 'ansicht' => 'liste']);
    $this->assertStringContainsString('zeit=vergangen', $past);
    $odd = $this->page(['ansicht' => '<script>']);
    $this->assertStringContainsString('events__items--raster', $odd);
    $this->assertStringNotContainsString('<script>', $odd);
  }

  private function page(array $query = []): string {
    $request = Request::create('/veranstaltungen', 'GET', $query);
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
    return $this->html(EventsController::create($this->container)->page());
  }

  public function testContentTypeFields(): void {
    $expect = ['when' => TRUE, 'kind' => TRUE, 'format' => TRUE, 'place' => FALSE, 'url' => FALSE, 'group' => FALSE, 'body' => TRUE];
    foreach ($expect as $key => $required) {
      $field = FieldConfig::loadByName('node', 'event', 'field_event_' . $key);
      $this->assertNotNull($field, $key);
      $this->assertSame($required, $field->isRequired(), $key);
    }
  }

  public function testUpcomingAndPastAreSplitAndSorted(): void {
    $this->event('Spaeter', '+20 days', '+20 days +2 hours');
    $this->event('Bald', '+2 days', '+2 days +2 hours');
    $this->event('Laeuft gerade', '-1 hour', '+2 hours');
    $this->event('Gestern', '-1 day', '-1 day +2 hours');
    $this->event('Vorletzte Woche', '-14 days', '-14 days +2 hours');
    $this->event('Entwurf', '+5 days', '+5 days +1 hour', ['status' => 0]);
    $events = $this->container->get('dc_events.events');
    $this->assertSame(['Laeuft gerade', 'Bald', 'Spaeter'], array_column($events->list(TRUE), 'title'));
    $this->assertSame(['Gestern', 'Vorletzte Woche'], array_column($events->list(FALSE), 'title'));
    $this->assertSame(3, $events->count(TRUE));
    $this->assertSame(2, $events->count(FALSE));
  }

  public function testRowHasDateBadgeAndTimeRange(): void {
    $node = $this->event('Treff', '+3 days 17:00', '+3 days 20:00');
    $row = $this->container->get('dc_events.events')->row($node);
    $this->assertNotSame('', $row['day']);
    $this->assertMatchesRegularExpression('/^\d\d\.\d\d\.\d{4}, \d\d:\d\d–\d\d:\d\d Uhr$/', $row['when']);
    $this->assertSame('Treffen einer Usergroup', $row['kind']);
    $this->assertSame('Vor Ort', $row['format']);
    $multi = $this->event('Camp', '+10 days 09:00', '+11 days 17:00');
    $this->assertMatchesRegularExpression('/ – /', $this->container->get('dc_events.events')->row($multi)['when']);
  }

  public function testPageTabsAndEmptyState(): void {
    $this->assertStringContainsString('Gerade ist nichts geplant', $this->page());
    $this->event('Bald', '+2 days', '+2 days +2 hours');
    $this->event('Gestern', '-1 day', '-1 day +2 hours');
    $upcoming = $this->page();
    $this->assertStringContainsString('Bald', $upcoming);
    $this->assertStringNotContainsString('Gestern', $upcoming);
    $this->assertStringContainsString('Anmelden und Veranstaltung eintragen', $upcoming);
    $past = $this->page(['zeit' => 'vergangen']);
    $this->assertStringContainsString('Gestern', $past);
    $this->assertStringNotContainsString('Bald', $past);
  }

  public function testBlockShowsThreeNextEvents(): void {
    foreach ([1, 2, 3, 4] as $i) {
      $this->event("Termin $i", "+$i days", "+$i days +1 hour");
    }
    $block = UpcomingEventsBlock::create($this->container, [], 'dc_events_upcoming', ['provider' => 'dc_events']);
    $html = $this->html($block->build());
    $this->assertStringContainsString('Termin 1', $html);
    $this->assertStringContainsString('Termin 3', $html);
    $this->assertStringNotContainsString('Termin 4', $html);
  }

  public function testInstallGrantsMembersAndPlacesBlock(): void {
    dc_events_grant_permissions();
    $role = Role::load('authenticated');
    foreach (['create event content', 'edit own event content', 'delete own event content'] as $perm) {
      $this->assertTrue($role->hasPermission($perm), $perm);
    }
    $this->assertFalse(Role::load('anonymous')->hasPermission('create event content'));
    $this->assertTrue(dc_events_place_block());
    $this->assertFalse(dc_events_place_block(), 'zweiter Aufruf legt keinen Block doppelt an');
  }

  public function testValidationNeedsPlaceOnsiteAndLinkOnline(): void {
    $run = function (string $format, string $place, string $url): array {
      $state = new FormState();
      $state->setValues(['field_event_format' => [['value' => $format]], 'field_event_place' => [['value' => $place]], 'field_event_url' => [['uri' => $url]]]);
      $form = [];
      EventHooks::validatePlaceAndLink($form, $state);
      return array_keys($state->getErrors());
    };
    $this->assertSame(['field_event_place'], $run('onsite', '', ''));
    $this->assertSame([], $run('onsite', 'Köln', ''));
    $this->assertSame(['field_event_url'], $run('online', '', ''));
    $this->assertSame([], $run('online', '', 'https://example.org'));
    $this->assertSame(['field_event_place', 'field_event_url'], $run('hybrid', '', ''));
  }

}
