{{--
    @file security-alert.blade.php
    @path resources/views/emails/core/security-alert.blade.php
    @project JS web-platform
    @author JS
    @created 2026
    @description Alert of a critical security event (SecurityAlertMail): what, when, from which IP
    and on which page, a button to the event in the monitoring and how to stop these e-mails.
    $kind 'probing' (issue #84): one IP keeps trying to inject attack code - its own heading and
    window (per IP).
    Shell, brand header and company footer: emails/layouts/auth.blade.php (the admin e-mails).
--}}
@use('App\Support\Mail\EmailText')
@extends('emails.layouts.auth')
@php
    /** Brand name and colour (also used by the layout) - the colour can come from the Mailable (accentColor). */
    $brand  = $companyName ?? config('app.name');
    $accent = $accentColor ?? '#18181b';
    $time   = \App\Support\Time\AppTime::display($event->last_seen_at, 'd.m.Y H:i T'); // the zone of the installation (issue #86)
@endphp

@section('title', __('Security alert'))

{{-- Preheader: preview text shown in the inbox list, hidden in the body --}}
@section('preheader')
    {{ __(':type from :ip at :time.', ['type' => $typeLabel, 'ip' => $event->ip_address ?? __('an unknown IP address'), 'time' => $time]) }}
@endsection

@section('content')
{{-- Security notice --}}
<tr>
<td style="padding:24px 40px 0;">
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:14px 16px;">
        <p style="margin:0;font-size:15px;line-height:1.6;color:#b91c1c;">
            @if (($kind ?? 'critical') === 'probing')
                <strong>{{ __('Repeated attack attempt: :type', ['type' => $typeLabel]) }}</strong>
            @else
                <strong>{{ __('Critical security event: :type', ['type' => $typeLabel]) }}</strong>
            @endif
        </p>
    </div>
</td>
</tr>

{{-- Body copy --}}
<tr>
<td style="padding:20px 40px 0;">
    <p style="margin:0 0 12px;font-size:16px;line-height:1.5;color:#484848;">
        {{ EmailText::rich('Time: :value', ['value' => $time]) }}<br>
        {{ EmailText::rich('IP address: :value', ['value' => $event->ip_address ?? __('unknown')]) }}<br>
        {{ EmailText::rich('Page: :value', ['value' => $event->route ?? __('unknown')]) }}<br>
        {{ EmailText::rich('Occurrences so far: :value', ['value' => $event->occurrences]) }}
    </p>
    <p style="margin:0 0 24px;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('Open the event in the security monitoring - it explains what happened and what to do.') }}
        @if (($kind ?? 'critical') === 'probing')
            {{ __('Further attempts from this IP address within :validity are not e-mailed; the monitoring shows them all, with every tried address.', ['validity' => trans_choice(':count minutes', $windowMinutes)]) }}
        @else
            {{ __('Further critical events of this type within :validity are not e-mailed; the monitoring shows them all.', ['validity' => trans_choice(':count minutes', $windowMinutes)]) }}
        @endif
    </p>
</td>
</tr>

{{-- CTA button --}}
<tr>
<td style="padding:0 40px 28px;">
    <table role="presentation" cellpadding="0" cellspacing="0">
    <tr>
    <td style="background:{{ $accent }};border-radius:4px;">
        <a href="{{ $eventUrl }}"
           style="display:inline-block;padding:14px 24px;font-size:16px;font-weight:600;
                  color:#ffffff;text-decoration:none;border-radius:4px;">
            {{ __('Open the event') }}
        </a>
    </td>
    </tr>
    </table>
</td>
</tr>

{{-- How to stop --}}
<tr>
<td style="padding:0 40px 32px;">
    <p style="margin:0;font-size:13px;line-height:1.5;color:#71717a;">
        {{ __('You get these e-mails because you switched them on in My account → Preferences. You can switch them off there at any time.') }}
    </p>
    <p style="margin:12px 0 0;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('Thanks,') }}<br>
        {{ __('The :brand team', ['brand' => $brand]) }}
    </p>
</td>
</tr>
@endsection
