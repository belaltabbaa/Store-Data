@if($paginator->hasPages())
<nav aria-label="{{ $paginator->getPageName() === 'employees_page' ? 'صفحات الموظفين' : 'صفحات العائديات' }}"><ul class="pagination">
    <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">@if($paginator->onFirstPage())<span class="page-link" aria-disabled="true">السابق</span>@else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>@endif</li>
    @foreach($elements as $element)
        @if(is_string($element))<li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>@endif
        @if(is_array($element))@foreach($element as $page => $url)<li class="page-item {{ $page === $paginator->currentPage() ? 'active' : '' }}">@if($page === $paginator->currentPage())<span class="page-link" aria-current="page">{{ $page }}</span>@else<a class="page-link" href="{{ $url }}">{{ $page }}</a>@endif</li>@endforeach @endif
    @endforeach
    <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">@if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>@else<span class="page-link" aria-disabled="true">التالي</span>@endif</li>
</ul></nav>
@endif

