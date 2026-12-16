{{--
    @file password-reset.blade.php
    @path resources/views/emails/auth/password-reset.blade.php
    @project JS web-platform
    @author JS
    @created 2026
    @description E-mail with the password reset link (PasswordResetRequested) - asked for by the
    account itself, or sent by an administrator (`sentByAdministrator`, other text, 24 h), palette of the admin
    (#18181b / #71717a / #ececea). Shell, brand header and company footer:
    emails/layouts/auth.blade.php.
--}}
@use('App\Support\Mail\EmailText')
@extends('emails.layouts.auth')
@php
    /** Brand name and colour (also used by the layout) - the colour can come from the Mailable (accentColor). */
    $brand  = $companyName ?? config('app.name');
    $accent = $accentColor ?? '#18181b';
    /** Validity in words: minutes for the own request (15), hours for a link of an administrator (24). */
    $byAdministrator = (bool) ($sentByAdministrator ?? false);
    $validity = $expiresInMinutes >= 120 ? trans_choice(':count hours', intdiv($expiresInMinutes, 60)) : trans_choice(':count minutes', $expiresInMinutes);
@endphp

@section('title', __('Reset your password'))

{{-- Preheader: preview text shown in the inbox list, hidden in the body --}}
@section('preheader')
    @if ($byAdministrator)
        {{ __('An administrator sent you a link to set a new password. The link is valid for :validity.', ['validity' => $validity]) }}
    @else
        {{ __("We've received a request to reset your password. The link is valid for :validity.", ['validity' => $validity]) }}
    @endif
@endsection

@section('content')
{{-- Body copy --}}
<tr>
<td style="padding:24px 40px 0;">
    <p style="margin:0 0 20px;font-size:16px;line-height:1.5;color:#484848;">
        {{ __('Hi,') }}
    </p>
    <p style="margin:0 0 20px;font-size:16px;line-height:1.5;color:#484848;">
        @if ($byAdministrator)
            {{ EmailText::rich('An administrator sent you a link to set a new password for your account :email.', ['email' => $user->user_email]) }}
            {{ __('Nobody else knows the new password - you choose it yourself.') }}
        @else
            {{ EmailText::rich("We've received a request to reset the password for your account :email.", ['email' => $user->user_email]) }}
        @endif
    </p>
    <p style="margin:0 0 28px;font-size:16px;line-height:1.5;color:#484848;">
        @if ($byAdministrator)
            {{ __('Your current password works until you set a new one.') }}
            {{ __('The link is valid for :validity and can only be used once.', ['validity' => $validity]) }}
            {{ __('If you did not expect it, contact your system administrator.') }}
        @else
            {{ __("If you didn't make the request, just ignore this message. Otherwise, you can reset your password.") }}
            {{ __('The link is valid for :validity and can only be used once.', ['validity' => $validity]) }}
        @endif
    </p>
</td>
</tr>

{{-- CTA button (bulletproof table button, left-aligned like the reference) --}}
<tr>
<td style="padding:0 40px 28px;">
    <table role="presentation" cellpadding="0" cellspacing="0">
    <tr>
    <td style="background:{{ $accent }};border-radius:4px;">
        <a href="{{ $resetUrl }}"
           style="display:inline-block;padding:14px 24px;font-size:16px;font-weight:600;
                  color:#ffffff;text-decoration:none;border-radius:4px;">
            {{ __('Reset your password') }}
        </a>
    </td>
    </tr>
    </table>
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

{{-- Fallback link --}}
<tr>
<td style="padding:0 40px 32px;">
    <p style="margin:0;font-size:13px;line-height:1.6;color:#767676;">
        {{ __('Button not working? Copy and paste this link into your browser:') }}<br>
        <span style="word-break:break-all;color:#484848;">{{ $resetUrl }}</span>
    </p>
</td>
</tr>
@endsection
