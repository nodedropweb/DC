# Application Service "dcbot": sendet Drupal-Benachrichtigungen (ADR-0012).
# Kein eigenes Passwort, kein Login: Drupal handelt mit dem as_token als @dcbot.
id: dcbot
url: null                       # Synapse pusht keine Events an Drupal (nur Senden)
as_token: "__AS_TOKEN__"
hs_token: "__HS_TOKEN__"
sender_localpart: dcbot
rate_limited: false
namespaces:
  users:
    - exclusive: true
      regex: "@dcbot:__SERVER_NAME_RE__"
  aliases: []
  rooms: []
