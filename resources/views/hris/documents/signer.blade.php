@php
    $signer = $documentSigner ?? ['name' => null, 'position' => 'HR / Direktur', 'signature' => null, 'stamp' => null];
@endphp
<div style="position: relative; height: 65px; margin: 4px 0;">
    @if(!empty($signer['stamp']))
        <img src="{{ $signer['stamp'] }}" alt="Stempel perusahaan" style="position: absolute; left: 0; top: 0; max-width: 80px; max-height: 65px;">
    @endif
    @if(!empty($signer['signature']))
        <img src="{{ $signer['signature'] }}" alt="Tanda tangan penanggung jawab" style="position: absolute; left: 20px; top: 4px; max-width: 110px; max-height: 58px;">
    @endif
</div>
@if(!empty($signer['name']))
    <div style="font-weight: bold; text-decoration: underline;">{{ $signer['name'] }}</div>
@endif
<div>{{ $signer['position'] }}</div>
