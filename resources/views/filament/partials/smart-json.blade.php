@php
    $pretty = is_string($data ?? null)
        ? $data
        : json_encode($data ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
@endphp
<pre dir="ltr" class="max-h-96 overflow-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100 dark:bg-gray-900">{{ $pretty }}</pre>