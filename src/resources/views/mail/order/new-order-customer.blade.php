<x-mail::message>
@php($company = config("privacy-policy.company") ? config("privacy-policy.company") : config('app.name'))
@if (!empty($customer->name))
# Здравствуйте, {{ $customer->name }}!
@else
# Здравствуйте!
@endif

@php($total = str_replace(" ", "&nbsp;", $order->human_total) . "&nbsp;рублей.")
Вы оформили заказ {{ $order->number }} на сумму {!! $total !!}

<x-mail::table>
| Товар | Количество | Сумма |
| :---- | :--------: | ----: |
@foreach ($items as $item)
@php($total = str_replace(" ", "&nbsp;", $item->human_total) . "&nbsp;р.")
@php($isEqual = $item->title == $item->variation_title)
| {{ $isEqual ? $item->title : "{$item->title}: {$item->variation_title}" }} | {{ $item->quantity }} | {!! $total !!} |
@endforeach
</x-mail::table>

<x-mail::table>
| Данные заказа | Значение |
| :------------ | :------- |
@foreach ($order->customer_data as $item)
@if (is_array($item) && count($item) === 2)
| {{ $item[0] }} | {{ $item[1] }} |
@endif
@endforeach
</x-mail::table>

Не отвечайте на это сообщение. При возникновении вопросов по заказу позвоните по телефону, указанному на сайте [{{ $company }}]({{ config("app.url") }})

С уважением, {{ $company }}
</x-mail::message>
