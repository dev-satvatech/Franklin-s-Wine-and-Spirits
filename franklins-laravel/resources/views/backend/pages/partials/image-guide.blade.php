@use('App\Http\Requests\Backend\Storefront\HomeBannerRequest')
{{-- What a banner image should be like. --}}
<dl class="banner-guide">
  <div><dt>Recommended dimensions</dt><dd>1920 × 600 px</dd></div>
  <div><dt>Maximum file size</dt><dd>{{ HomeBannerRequest::MAX_IMAGE / 1024 }} MB</dd></div>
  <div><dt>Recommended file size</dt><dd>Below {{ HomeBannerRequest::RECOMMENDED_IMAGE }} KB</dd></div>
</dl>
