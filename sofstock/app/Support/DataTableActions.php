<?php

namespace App\Support;

class DataTableActions
{
    public static function link(string $url, string $icon, string $label): string
    {
        $color = $icon === 'pencil'
            ? 'text-blue-600 hover:bg-blue-50 hover:text-blue-900'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
        $svg = view('layouts.partials.icons', ['icon' => $icon])->render();

        return '<a href="'.e($url).'" class="rounded-md p-2 '.$color.'" title="'.e($label).'" aria-label="'.e($label).'"><span class="block h-5 w-5" aria-hidden="true">'.$svg.'</span></a>';
    }

    public static function delete(string $url, string $label, ?string $confirmation = null): string
    {
        $confirmationAttribute = $confirmation === null
            ? ''
            : ' onsubmit="return confirm('.e(json_encode($confirmation, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)).')"';
        $svg = view('layouts.partials.icons', ['icon' => 'trash'])->render();

        return '<form method="POST" action="'.e($url).'"'.$confirmationAttribute.'>'.csrf_field().'<input type="hidden" name="_method" value="DELETE"><button class="rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900" type="submit" title="'.e($label).'" aria-label="'.e($label).'"><span class="block h-5 w-5" aria-hidden="true">'.$svg.'</span></button></form>';
    }
}
