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
