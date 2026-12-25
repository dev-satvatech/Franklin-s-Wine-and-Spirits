<?php

namespace App\Enums;

/** What an uploaded image is for. Each has a folder of its own on the media disk: media/{value}/. */
enum MediaUsage: string
{
    case Product = 'product';
    case ProductFamily = 'product_family';
    case ProductSize = 'product_size';
    case Slider = 'slider';
    case Coupon = 'coupon';
    case WebsiteNotification = 'website_notification';
    case Category = 'category';
    case Brand = 'brand';
    case Department = 'department';
    case Tag = 'tag';
    case Event = 'event';
    case Logo = 'logo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product placeholders',
            self::ProductFamily => 'Product images',
            self::ProductSize => 'Product size images',
            self::Slider => 'Home page slider',
            self::Coupon => 'Coupons',
            self::WebsiteNotification => 'Website notifications',
            self::Category => 'Categories',
            self::Brand => 'Brands',
            self::Department => 'Departments',
            self::Tag => 'Tags',
            self::Event => 'Events',
            self::Logo => 'Logo and favicon',
            self::Other => 'Other',
        };
    }

    public function directory(): string
    {
        return 'media/'.$this->value;
    }
}
