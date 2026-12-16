{{--
    @file system-status-alert.blade.php
    @path resources/views/emails/core/system-status-alert.blade.php
    @project JS web-platform
    @author JS
    @created 2026
    @description E-mail of the system status (SystemStatusAlertMail): a check started to fail
    (red notice, the new failures, the other failures and the warnings of the run) or works again
    (green notice, what is fixed, what still fails); a button to Core → Stav systému and how to
    stop these e-mails. Shell, brand header and company footer: emails/layouts/auth.blade.php.
    @note Only names of checks and sentences of their results - no secrets or personal data.
--}}
@use('App\Support\Mail\EmailText')
@extends('emails.layouts.auth')
@php
    /** Brand name and colour (also used by the layout). */
    $brand  = $companyName ?? config('app.name');
    $accent = $accentColor ?? '#18181b';
@endphp

@section('title', $isProblem ? __('System status: problem') : __('System status: resolved'))

{{-- Preheader: preview text shown in the inbox list, hidden in the body --}}
@section('preheader')
    {{ $installation }}: {{ $isProblem ? __('a check started to fail') : __('a check works again') }} ({{ $time }}).
@endsection

@section('content')
{{-- Notice --}}
<tr>
<td style="padding:24px 40px 0;">
    @if ($isProblem)
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:14px 16px;">
        <p style="margin:0;font-size:15px;line-height:1.6;color:#b91c1c;">
            <strong>{{ __('A system check of :installation started to fail.', ['installation' => $installation]) }}</strong>
        </p>
    </div>
    @else
    <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:4px;padding:14px 16px;">
        <p style="margin:0;font-size:15px;line-height:1.6;color:#047857;">
            <strong>{{ __('A system check of :installation works again.', ['installation' => $installation]) }}</strong>
        </p>
    </div>
    @endif
</td>
</tr>

{{-- What happened --}}
<tr>
<td style="padding:20px 40px 0;">
    <p style="margin:0 0 8px;font-size:16px;line-height:1.5;color:#484848;">
        {{ EmailText::rich('Time of the check: :time', ['time' => $time]) }}
    </p>
    <p style="margin:12px 0 6px;font-size:16px;line-height:1.5;color:#222222;font-weight:600;">
        {{ $isProblem ? __('New problems') : __('Works again') }}
    </p>
    <ul style="margin:0 0 12px;padding-left:20px;font-size:15px;line-height:1.6;color:#484848;">
        @foreach ($items as $item)
            <li><strong style="color:#222222;">{{ $item['label'] }}</strong> - {{ $item['text'] }}</li>
        @endforeach
    </ul>
    @if (count($otherFailing))
    <p style="margin:12px 0 6px;font-size:16px;line-height:1.5;color:#222222;font-weight:600;">
        {{ $isProblem ? __('Other failures') : __('Still failing') }}
    </p>
    <ul style="margin:0 0 12px;padding-left:20px;font-size:15px;line-height:1.6;color:#484848;">
        @foreach ($otherFailing as $item)
            <li><strong style="color:#222222;">{{ $item['label'] }}</strong> - {{ $item['text'] }}</li>
        @endforeach
    </ul>
    @endif
    @if ($isProblem && count($warnings))
    <p style="margin:12px 0 6px;font-size:16px;line-height:1.5;color:#222222;font-weight:600;">
        {{ __('Warnings') }}
    </p>
    <ul style="margin:0 0 12px;padding-left:20px;font-size:15px;line-height:1.6;color:#484848;">
        @foreach ($warnings as $item)
            <li><strong style="color:#222222;">{{ $item['label'] }}</strong> - {{ $item['text'] }}</li>
        @endforeach
    </ul>
    @endif
    <p style="margin:12px 0 24px;font-size:16px;line-height:1.5;color:#484848;">
        @if ($isProblem)
            {{ __('You get one e-mail per problem and one when it is fixed.') }}
        @endif
        {{ __('The page shows every check and its history.') }}
    </p>
</td>
</tr>

{{-- CTA button --}}
<tr>
<td style="padding:0 40px 28px;">
    <table role="presentation" cellpadding="0" cellspacing="0">
    <tr>
    <td style="background:{{ $accent }};border-radius:4px;">
        <a href="{{ $statusUrl }}"
           style="display:inline-block;padding:14px 24px;font-size:16px;font-weight:600;
                  color:#ffffff;text-decoration:none;border-radius:4px;">
            {{ __('Open the system status') }}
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
