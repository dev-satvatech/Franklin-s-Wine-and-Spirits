<?php

namespace Tests\Unit;

use App\Support\SvgIcon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SvgIconTest extends TestCase
{
    public function test_shapes_stay_and_everything_else_goes(): void
    {
        $svg = '<?xml version="1.0"?><!-- from a file --><svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 24 24" class="x" style="position:fixed" fill="none" stroke="#123456" onload="alert(1)">'
            .'<script>alert(1)</script><style>*{display:none}</style><a href="javascript:alert(1)"><path d="M0 0"/></a><image href="https://example.com/x.png"/><foreignObject><p>Hi</p></foreignObject>'
            .'<g stroke-width="2"><path d="M5 21h14" onclick="alert(1)"/><circle cx="1" cy="1" r="1" fill="url(https://example.com/#x)"/></g><g/></svg>';

        $this->assertSame(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><g stroke-width="2"><path d="M5 21h14"/><circle cx="1" cy="1" r="1" fill="currentColor"/></g></svg>',
            SvgIcon::clean($svg),
        );
        $this->assertSame(SvgIcon::clean($svg), SvgIcon::clean(SvgIcon::clean($svg)));
    }

    #[DataProvider('notIcons')]
    public function test_anything_that_is_not_an_icon_is_refused(?string $svg): void
    {
        $this->assertNull(SvgIcon::clean($svg));
    }

    public static function notIcons(): array
    {
        return [
            'nothing' => [null],
            'icon font' => ['<i class="fas fa-star"></i>'],
            'file name' => ['star.svg'],
            'broken' => ['<svg viewBox="0 0 24 24"><path d="M0 0"></svg>'],
            'no shapes' => ['<svg viewBox="0 0 24 24"><text>New</text></svg>'],
            'no viewBox' => ['<svg><path d="M0 0"/></svg>'],
            'entities' => ['<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg viewBox="0 0 24 24"><path d="M0 0"/>&x;</svg>'],
            'another element' => ['<svgx viewBox="0 0 24 24"><path d="M0 0"/></svgx>'],
        ];
    }
}
