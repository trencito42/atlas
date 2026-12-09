@component('mail::message')
# Resetare parolă cont importat

Salut, {{ $user->name }}!

Contul tău a fost importat din vechea platformă XenForo pe {{ config('product.community.name') }}. Pentru siguranță, trebuie să îți setezi o parolă nouă.

@component('mail::button', ['url' => route('password.request')])
Resetează parola
@endcomponent

Dacă nu ai cerut această acțiune, ignoră acest email.

Mulțumim,
Echipa {{ config('product.community.name') }}
@endcomponent
