@component('mail::message')
# Logo Test

This is a test email to verify that the brand logo is correctly displayed in the header.

@component('mail::button', ['url' => config('app.url')])
Visit App
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
