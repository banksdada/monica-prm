@php
    $currency = $deal->currency;
    $format = fn ($amount) => $currency.' '.number_format((float) $amount, 2, '.', ',');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Quote') }} · {{ $deal->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 40px 20px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Nunito, sans-serif; color: #111827; background: #f3f4f6; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; border-radius: 8px; padding: 40px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; border-bottom: 1px solid #e5e7eb; padding-bottom: 24px; margin-bottom: 24px; }
        h1 { margin: 0 0 4px; font-size: 24px; }
        .muted { color: #6b7280; font-size: 14px; }
        .meta { text-align: right; font-size: 14px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; }
        th { text-align: left; border-bottom: 1px solid #e5e7eb; padding: 8px; color: #6b7280; font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        th.num, td.num { text-align: right; }
        td { border-bottom: 1px solid #f3f4f6; padding: 10px 8px; vertical-align: top; }
        .totals { display: flex; justify-content: flex-end; }
        .totals div { min-width: 240px; display: flex; justify-content: space-between; padding: 8px 0; }
        .totals .grand { border-top: 2px solid #111827; font-size: 18px; font-weight: 700; }
        .actions { max-width: 800px; margin: 0 auto 16px; display: flex; justify-content: flex-end; }
        .actions button { background: #111827; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; cursor: pointer; font-size: 14px; }
        footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
    </div>

    <div class="sheet">
        <header>
            <div>
                <h1>{{ $deal->name }}</h1>
                <p class="muted">{{ __('Quote prepared for') }}</p>
                @if ($deal->contact)
                    <p>{{ $deal->contact->name }}</p>
                @endif
                @if ($deal->company)
                    <p class="muted">{{ $deal->company->name }}</p>
                @endif
            </div>

            <div class="meta">
                <p><strong>{{ __('Quote') }} #{{ $deal->id }}</strong></p>
                <p>{{ __('Date') }}: {{ now()->isoFormat(trans('format.date')) }}</p>
                @if ($deal->expected_close_date)
                    <p>{{ __('Valid until') }}: {{ $deal->expected_close_date->isoFormat(trans('format.date')) }}</p>
                @endif
                @if ($deal->owner)
                    <p>{{ __('Prepared by') }}: {{ $deal->owner->name }}</p>
                @endif
            </div>
        </header>

        @if ($deal->lineItems->count() > 0)
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Description') }}</th>
                        <th class="num">{{ __('Qty') }}</th>
                        <th class="num">{{ __('Unit price') }}</th>
                        <th class="num">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deal->lineItems as $item)
                        <tr>
                            <td>
                                {{ $item->name }}
                                @if ($item->description)
                                    <div class="muted">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ','), '0'), '.') }}</td>
                            <td class="num">{{ $format($item->unit_price) }}</td>
                            <td class="num">{{ $format($item->total()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <div class="grand">
                    <span>{{ __('Total') }}</span>
                    <span>{{ $format($total) }}</span>
                </div>
            </div>
        @else
            <p class="muted">{{ __('No line items yet. Add products or services to the deal to build a quote.') }}</p>
        @endif

        @if ($deal->description)
            <p>{{ $deal->description }}</p>
        @endif

        <footer>
            {{ $vault->name }} · {{ __('Generated from') }} {{ config('app.name') }}
        </footer>
    </div>
</body>
</html>
