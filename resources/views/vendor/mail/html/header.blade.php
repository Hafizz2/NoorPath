@props(['url'])
{{-- Every email starts with the Rihla logo (made by `php artisan rihla:brand`). --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/brand/rihla-logo-email.png') }}" width="96" height="96" alt="Rihla — رحلة · ሪሕላ" style="width: 96px; height: 96px; border: 0;">
</a>
</td>
</tr>
