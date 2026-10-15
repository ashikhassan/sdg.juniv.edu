<x-mail::message>
# Please confirm your subscription

Hello{{ $subscriber->name ? ' '.$subscriber->name : '' }},

Someone, hopefully you, asked to receive the monthly **Jahangirnagar University SDG Newsletter** at {{ $subscriber->email }}.

<x-mail::button :url="$confirmUrl" color="success">
Yes, subscribe me
</x-mail::button>

This link works for {{ $ttlHours }} hours. If you did not ask for this, ignore this email and you will not be added.

You can read how we use your email address in our [newsletter privacy policy]({{ $policyUrl }}), and [unsubscribe]({{ $unsubscribeUrl }}) at any time.

Thanks,<br>
JU SDG Portal
</x-mail::message>
