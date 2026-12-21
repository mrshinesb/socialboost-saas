@if($customer->hasVerifiedEmail())
    <span class="badge good">Email verified</span>
@elseif($customer->needsVerification())
    <span class="badge warn">Awaiting email verification</span>
@else
    <span class="muted">Verification not required</span>
@endif
