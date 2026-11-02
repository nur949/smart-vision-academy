{{-- Checkout: lets mod-grow.js keep a guest's phone/email for one cart reminder. Logged-in carts are saved by the Cart service. --}}
@guest
@include('site.grow.partials.assets')
<span data-grow-cart-contact data-url="{{ route('grow.cart.contact') }}" hidden></span>
@endguest
