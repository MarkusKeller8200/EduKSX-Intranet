<?php

namespace App\Providers;

use App\Data\Dictionary;
use App\Data\Purposes;
use App\Listeners\ReceivePlannerEvent;
use App\Models\User;
use App\Privacy\AnnouncementArchive;
use App\Privacy\Erasure;
use App\Privacy\Retention;
use App\Support\IntranetSettings;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Archive\ArchiveOffers;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(Settings::class, fn (Settings $settings) => IntranetSettings::define($settings));
    }

    public function boot(): void
    {
        Event::listen('eduksx:planner.event.changed', ReceivePlannerEvent::class);
        Dictionary::register();
        Purposes::register();
        Erasure::register();
        ArchiveOffers::deleteUsing(AnnouncementArchive::KIND, fn (array $ids) => $this->app->make(Retention::class)->deleteAnnouncements($ids));
        Abilities::registerGates(fn (mixed $user): array => $user instanceof User ? $user->roleNames() : []);
    }
}
