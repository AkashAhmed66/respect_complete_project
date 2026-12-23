# Push notifications through Firebase topics

A published notice, tip, training, quiz or survey used to be sent **to each phone**: one HTTP call per device (about
13 ms each), 500 devices per queue job. A factory of 1,000–2,000 workers therefore took 10–20 seconds to finish, and the
last phones got the notification that much later.

Now the phones are **subscribed to topics** and a publish is **one call per topic**. Firebase does the fan-out, so the
time no longer depends on how many workers there are.

| Topic | Who is in it | Used for |
|---|---|---|
| `all` | every phone | content published for everyone (factory 0) |
| `f12` | every phone of factory 12 | content for a whole factory (Super Admin's "all departments") |
| `f12_d90a8834de76` | factory 12, one department | content for chosen departments (the normal case) |

A department is named by a short hash of its name (case and surrounding spaces ignored, like the database does), because
topic names allow only letters, digits and `-_.~%`. A person is in a topic exactly when the old per-device query put them in
that audience, and the topics of one audience never overlap, so nobody is notified twice.

Replies to grievances (`SendChatPush`) are still sent to one device: they are for one person.

## No app update needed

Subscriptions are made **by the server** from the device token the app already registers (`users.remember_token`), so
phones that already have the app work at once.

## How the subscriptions are kept

`php artisan push:sync-topics` runs **every minute** (Laravel's scheduler, the same cron line as `tasks:prune`):

* a phone with a token that is not subscribed yet (a new login) is subscribed to its three topics;
* a phone whose department or factory changed is moved to the new topics;
* a phone that logged out (token cleared) or whose person was deleted is unsubscribed, so it stops receiving;
* a token Firebase says is dead is cleared.

The table `push_subscriptions` records what each phone is subscribed to. **A phone that is not subscribed yet is not
missed**: a publish sends to the subscribed phones by topic and to everyone else with the old per-device push. So the first
minute after someone logs in, and any phone the sync has not reached, still work. The only effect is that those few are
sent individually.

## Deploying

```bash
cd /var/www/respect-dashboard
git pull
php artisan migrate --force                 # push_subscriptions, push_deliveries.topics / topic_recipients
php artisan push:sync-topics --limit=20000  # subscribe everyone now (otherwise ~5,000 phones per minute)
php artisan queue:restart                   # the workers must load the new code
```

The scheduler must be running (the cron line `* * * * * www-data cd /var/www/respect-dashboard && php artisan schedule:run`
from QUEUE-WORKERS.md section 1.5). Without it nobody is ever subscribed and everything keeps working the old, slower way.

## Checking it

```bash
php artisan push:sync-topics                 # "Subscribed N, unsubscribed N, cleared N dead tokens, N failed"
```

```sql
-- How a publish was delivered: `topic_recipients` by topic, the rest per device (`chunks_total` jobs).
SELECT id, recipients, topic_recipients, sent, failed, chunks_total, topics
FROM push_deliveries ORDER BY id DESC LIMIT 10;
SELECT COUNT(*) FROM push_subscriptions;     -- phones subscribed
```

After the first sync, `chunks_total` should be 0 (or 1 for the few phones not yet subscribed) and `topic_recipients` should be
about `recipients`.

## Things to know

* **Logging out:** the phone is unsubscribed within a minute, not instantly.
* **Delivery report:** a topic send is one call, so Firebase does not report each phone. `sent` is the number of phones
  subscribed when it was sent; per-device failures are only visible for the per-device part.
* **Limits:** a phone can be in up to 2,000 topics (it uses 3); Firebase takes 1,000 tokens per subscribe call (handled);
  message size and rate limits are unchanged.
* **Changing the department of many workers** (an import) is picked up by the sync at 5,000 phones a minute.
* **Rolling back:** set `Schedule::command('push:sync-topics')` aside and `TRUNCATE push_subscriptions`: every publish
  then goes per device again, as before. Phones stay subscribed to topics on Firebase's side but nothing is sent to them.
