# Laravel Events, Listeners and Observers 📣

![Laravel Events, Listeners and Observers](cover.png)

> Split code with Laravel events: create an event and listeners, use model observers, and know when an event is not needed.

📖 Read on the blog: [blog.zimin.dev/laravel-events-listeners-observers](https://blog.zimin.dev/laravel-events-listeners-observers/)

▶️ Live demo: [zimindev.github.io/blog-laravel-events](https://zimindev.github.io/blog-laravel-events/)

Hi, friends! After an order you need to write off the goods, send a letter and tell the manager. If you put all this into the controller, in a year it will be three hundred lines long. An event helps: the controller says "an order was paid", and whoever is interested does their part.

```php
<?php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Facades\{Event, Schema};

class OrderPaid
{
    use Dispatchable;
    public function __construct(public readonly int $id, public readonly int $sum) {}
}

class SendReceipt
{
    public function handle(OrderPaid $event): void { echo "✉️  Receipt for order #$event->id\n"; }
}
class GiveBonuses
{
    public function handle(OrderPaid $event): void { echo '🎁 Bonuses: ', intdiv($event->sum, 20), "\n"; }
}

Event::listen(OrderPaid::class, SendReceipt::class);
Event::listen(OrderPaid::class, GiveBonuses::class);
Event::listen(function (OrderPaid $event) {
    if ($event->sum > 1000) echo "📞 A big order, call the client\n";
});

OrderPaid::dispatch(15, 1240);

// the events of a model come by themselves
Schema::create('posts', fn ($t) => [$t->id(), $t->string('title'), $t->string('slug'), $t->timestamps()]);
class Post extends Model
{
    protected $guarded = [];
    protected static function booted(): void
    {
        static::creating(fn (Post $post) => $post->slug ??= str($post->title)->slug());
    }
}
echo "\nSlug: ", Post::create(['title' => 'Hello, Events!'])->slug, "\n";
```

## Create

```bash
php artisan make:event OrderPaid
php artisan make:listener SendReceipt --event=OrderPaid
```

`app/Events/OrderPaid.php`:

```php
<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class OrderPaid
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Order $order) {}
}
```

Name an event in the past tense: it is a fact that has already happened.

`app/Listeners/SendReceipt.php`:

```php
<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Mail\Receipt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

final class SendReceipt implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        Mail::to($event->order->email)->send(new Receipt($event->order));
    }
}
```

You do not need to register it: Laravel looks at the `app/Listeners` folder and finds the event by the type in `handle`. The words `implements ShouldQueue` move the listener to a queue, and the client does not wait for the letter.

```bash
php artisan event:list     # who listens to what
```

## After the transaction

```php
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class OrderPaid implements ShouldDispatchAfterCommit
{
    // ...
}
```

Without this a queue may start before the order is saved and not find it. And if the transaction is cancelled, the letter will still fly away.

## Observers

When there is a lot of code around the events of one model:

`app/Observers/PostObserver.php`:

```php
final class PostObserver
{
    public function saved(Post $post): void
    {
        Cache::forget("post.$post->slug");
    }

    public function deleted(Post $post): void
    {
        Storage::disk('public')->delete($post->cover);
    }
}
```

`app/Models/Post.php`:

```php
#[ObservedBy(PostObserver::class)]
class Post extends Model { }
```

## A trap

```php
Post::where('is_old', true)->delete();   // observers will stay silent
Post::where('is_old', true)->get()->each->delete(); // they will work
```

A bulk query goes straight to the database and does not create models, so there are no events either.

## When an event is not needed

- One action after another in the same place: just call a method.
- The result is needed right away: an event does not return anything.
- You are looking for "why it was changed" for the third hour: there are too many events.

A good sign: the parts do not know about each other, and any of them can be switched off.

Read more: [Events in the Laravel documentation](https://laravel.com/docs/13.x/events).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real Laravel application in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-laravel-playground](https://github.com/zimindev/blog-laravel-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-create.sh](examples/02-create.sh)
- [03-create.php](examples/03-create.php)
- [04-create.php](examples/04-create.php)
- [05-create.sh](examples/05-create.sh)
- [06-after-the-transaction.php](examples/06-after-the-transaction.php)
- [07-observers.php](examples/07-observers.php)
- [08-observers.php](examples/08-observers.php)
- [09-a-trap.php](examples/09-a-trap.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
