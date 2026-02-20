{{-- resources/views/emails/reset-password.blade.php --}}
{{-- Template email reset password kustom SIAKAD --}}
{{-- Untuk menggunakan template ini, publish vendor: --}}
{{--   php artisan vendor:publish --tag=laravel-notifications --}}
{{-- Lalu update resources/views/vendor/notifications/email.blade.php --}}

@component('mail::message')
# Reset Password SIAKAD

Halo, **{{ $notifiable->name }}**,

Kami menerima permintaan untuk mengatur ulang password akun SIAKAD Anda
yang terdaftar dengan email **{{ $notifiable->email }}**.

Klik tombol di bawah untuk melanjutkan proses reset password:

@component('mail::button', ['url' => $url, 'color' => 'primary'])
Reset Password Saya
@endcomponent

**Link ini akan kedaluwarsa dalam {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} menit.**

Jika Anda tidak meminta reset password, abaikan email ini.
Password Anda tidak akan berubah sampai Anda mengklik link di atas.

---

Jika tombol di atas tidak berfungsi, salin dan tempel URL berikut
ke browser Anda:

`{{ $url }}`

---

Salam,  
**Tim IT {{ config('siakad.university.name') }}**  
{{ config('siakad.university.email') }} | {{ config('siakad.university.phone') }}

@endcomponent
