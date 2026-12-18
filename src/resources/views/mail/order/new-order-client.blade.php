<x-mail::message>
# Здравствуйте!

@php($total = str_replace(" ", "&nbsp;", $order->human_total) . "&nbsp;рублей.")
На сайте был оформлен заказ {{ $order->number }} на сумму {!! $total !!}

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

<x-mail::button :url="$url">
Просмотр
</x-mail::button>

С уважением,<br>
[{{ config('app.name') }}]({{ config("app.url") }})
</x-mail::message>
