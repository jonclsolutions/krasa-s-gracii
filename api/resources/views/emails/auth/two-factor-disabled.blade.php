{{--
    @file two-factor-disabled.blade.php
    @path resources/views/emails/auth/two-factor-disabled.blade.php
    @project JS web-platform
    @author JS
    @created 2026
    @description Notification that an administrator switched off the two-factor authentication of
    the account (TwoFactorDisabledNotification), same look as email-changed.blade.php. The security
    notice ("if you did not expect it") is framed to stand out.
    Shell, brand header and company footer: emails/layouts/auth.blade.php.
--}}
@use('App\Support\Mail\EmailText')
@extends('emails.layouts.auth')
@php
    /** Brand name and colour (also used by the layout) - the colour can come from the Mailable (accentColor). */
    $brand  = $companyName ?? config('app.name');
    $accent = $accentColor ?? '#18181b';
@endphp

@section('title', __('Two-factor authentication was turned off'))

{{-- Preheader: preview text shown in the inbox list, hidden in the body --}}
@section('preheader')
    {{ __('An administrator turned off two-factor authentication of your account on :time.', ['time' => $changedAt]) }}
@endsection

@section('content')
{{-- Body copy --}}
<tr>
<td style="padding:24px 40px 0;">
    <p style="margin:0 0 20px;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('Hi,') }}
    </p>
    <p style="margin:0 0 20px;font-size:16px;line-height:1.5;color:#484848;">
        {{ EmailText::rich('An administrator turned off two-factor authentication of your account :email on :time.', ['email' => $user->user_email, 'time' => $changedAt]) }}
        {{ __('Signing in now asks only for your password, without a code sent by e-mail.') }}
    </p>
    <p style="margin:0 0 28px;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('You can turn it on again any time in My account → Security.') }}
    </p>
</td>
</tr>

{{-- Security notice --}}
<tr>
<td style="padding:0 40px 28px;">
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:14px 16px;">
        <p style="margin:0;font-size:14px;line-height:1.6;color:#b91c1c;">
            <strong>{{ __("Didn't expect this?") }}</strong> {{ __('Contact your system administrator immediately.') }}
        </p>
    </div>
</td>
</tr>

{{-- Sign-off --}}
<tr>
<td style="padding:0 40px 32px;">
    <p style="margin:0;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('Thanks,') }}<br>
        {{ __('The :brand team', ['brand' => $brand]) }}
    </p>
</td>
</tr>
@endsection
