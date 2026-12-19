<?php

declare(strict_types=1);

namespace Drupal\Tests\dc_events\Kernel;

use Drupal\dc_events\Drupical;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel-Test: Übernahme deutscher Termine von Drupical (ADR-0052).
 *
 */

#[Group('dc_events')]
#[RunTestsInSeparateProcesses]
final class DrupicalKernelTest extends KernelTestBase {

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
    User::create(['name' => 'anon', 'uid' => 0, 'status' => 0])->save();
  }

  private function service(array $responses): Drupical {
    $client = new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
    return new Drupical($client, $this->container->get('entity_type.manager'), $this->container->get('config.factory'), $this->container->get('logger.factory')->get('dc_events'));
  }

  private function feed(array $items): Response {
    return new Response(200, ['Content-Type' => 'application/json'], json_encode($items));
  }

  public function testNormalizeRejectsUnsafeOrIncompleteEntries(): void {
    $ok = ['title' => 'Camp <b>X</b>', 'link' => 'https://www.drupal.org/community/events/x', 'from' => 1800000000, 'to' => 1800086400, 'city' => 'Berlin', 'type' => 'drupalcamp'];
    $n = Drupical::normalize($ok);
    $this->assertSame('Camp X', $n['title']);
    $this->assertSame('conference', $n['kind']);
    $this->assertSame('other', Drupical::normalize(['type' => 'neu'] + $ok)['kind']);
    foreach ([['link' => 'http://x.example/e'], ['link' => 'javascript:alert(1)'], ['link' => 'https://u@x.example/e'], ['link' => 'https://x.example:8443/e'], ['title' => ' '], ['from' => 0]] as $bad) {
      $this->assertNull(Drupical::normalize($bad + $ok), json_encode($bad));
    }
    $this->assertSame(1800000000, Drupical::normalize(['to' => 5] + $ok)['to'], 'Ende vor Beginn wird angeglichen');
  }

  public function testImportsOnlyGermanFutureEventsAndUpdatesWithoutDuplicates(): void {
    $now = 1790000000;
    $base = ['from' => $now + 86400 * 30, 'to' => $now + 86400 * 31, 'type' => 'drupalcamp'];
    $items = [
      'n1' => ['title' => 'Drupalcamp Munich', 'link' => 'https://www.drupal.org/community/events/munich', 'country' => 'Germany', 'city' => 'München'] + $base,
      'n2' => ['title' => 'Drupalcamp Wien', 'link' => 'https://www.drupal.org/community/events/wien', 'country' => 'Austria', 'city' => 'Wien'] + $base,
      'n3' => ['title' => 'Altes Treffen', 'link' => 'https://www.drupal.org/community/events/alt', 'country' => 'Germany', 'from' => $now - 86400 * 40, 'to' => $now - 86400 * 39, 'type' => 'localmeetup'],
      'n4' => ['title' => 'Ohne Land', 'link' => 'https://www.drupal.org/community/events/online', 'country' => ''] + $base,
      'n5' => ['title' => 'Unsicher', 'link' => 'http://www.drupal.org/community/events/http', 'country' => 'Germany'] + $base,
      'meta' => 'kein Termin',
    ];
    $stats = $this->service([$this->feed($items)])->import($now);
    $this->assertSame(['created' => 1, 'updated' => 0, 'skipped' => 5], $stats);
    $nodes = Node::loadMultiple();
    $this->assertCount(1, $nodes);
    $node = reset($nodes);
    $this->assertSame('Drupalcamp Munich', $node->label());
    $this->assertSame('München', $node->get('field_event_place')->value);
    $this->assertSame('conference', $node->get('field_event_kind')->value);
    $this->assertSame('https://www.drupal.org/community/events/munich', $node->get('field_event_url')->uri);
    $this->assertTrue($node->isPublished());
    $this->assertSame(0, (int) $node->getOwnerId());
    $items['n1']['title'] = 'Drupalcamp Munich 2027';
    $again = $this->service([$this->feed($items)])->import($now);
    $this->assertSame(['created' => 0, 'updated' => 1, 'skipped' => 5], $again);
    $this->assertCount(1, Node::loadMultiple());
    $this->assertSame('Drupalcamp Munich 2027', Node::load($node->id())->label());
  }

  public function testArchiveImportTakesPastGermanEventsOnlyWhenAsked(): void {
    $now = 1790000000;
    $past = ['title' => 'Drupal Camp Hamburg 2019', 'link' => 'https://www.drupal.org/community/events/hh-2019', 'country' => 'Germany', 'city' => 'Hamburg', 'from' => $now - 86400 * 900, 'to' => $now - 86400 * 899, 'type' => 'drupalcamp', 'format' => 'hybrid'];
    $service = $this->service([]);
    $this->assertSame(['created' => 0, 'updated' => 0, 'skipped' => 1], $service->importRecords([$past], FALSE, $now));
    $this->assertSame(['created' => 1, 'updated' => 0, 'skipped' => 1], $service->importRecords([$past, ['country' => 'Austria'] + $past], TRUE, $now));
    $nodes = Node::loadMultiple();
    $this->assertCount(1, $nodes);
    $node = reset($nodes);
    $this->assertSame('hybrid', $node->get('field_event_format')->value);
    $this->assertSame('Hamburg', $node->get('field_event_place')->value);
    $this->assertSame(['created' => 0, 'updated' => 1, 'skipped' => 1], $service->importRecords([$past, ['country' => 'Austria'] + $past], TRUE, $now));
    $this->assertCount(1, Node::loadMultiple());
  }

  public function testMemberEventsAreNeverOverwrittenAndFailuresAreHarmless(): void {
    $member = User::create(['name' => 'mitglied', 'status' => 1]);
    $member->save();
    Node::create(['type' => 'event', 'title' => 'Mein Eintrag', 'uid' => $member->id(), 'status' => 1,
      'field_event_when' => ['value' => '2030-01-01T10:00:00', 'end_value' => '2030-01-01T12:00:00'],
      'field_event_kind' => 'meetup', 'field_event_format' => 'onsite', 'field_event_place' => 'Köln',
      'field_event_url' => ['uri' => 'https://www.drupal.org/community/events/munich'],
    ])->save();
    $now = 1790000000;
    $item = ['title' => 'Fremd', 'link' => 'https://www.drupal.org/community/events/munich', 'country' => 'Germany', 'from' => $now + 100, 'to' => $now + 200, 'type' => 'drupalcamp'];
    $this->assertSame(['created' => 0, 'updated' => 0, 'skipped' => 1], $this->service([$this->feed([$item])])->import($now));
    $this->assertSame('Mein Eintrag', Node::load(1)->label());
    $this->assertNull($this->service([new Response(500, [], 'kaputt')])->import($now));
    $this->assertNull($this->service([new Response(200, [], 'kein json')])->import($now));
  }

}
