@props([
    'minutes' => null,
    'toc' => [],
])
<div class="blog-tools" x-data="{
        reading: false,
        toggle() {
            this.reading = !this.reading;
            document.getElementById('main')?.classList.toggle('reading-mode', this.reading);
        }
    }">
    <button type="button" @click="toggle()" x-text="reading ? 'إلغاء وضع القراءة' : 'وضع القراءة'"></button>
    @if (! empty($toc))
        <details>
            <summary>فهرس المقال</summary>
            <ul>
                @foreach ($toc as $i => $heading)
                    <li><a href="#toc-{{ $i }}">{{ $heading }}</a></li>
                @endforeach
            </ul>
        </details>
        <nav aria-label="فهرس المقال">
            <ol>
                @foreach ($toc as $i => $heading)
                    <li><a href="#toc-{{ $i }}">{{ $heading }}</a></li>
                @endforeach
            </ol>
        </nav>
    @endif
</div>
