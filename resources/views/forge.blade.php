<svg class="forge" viewBox="0 0 720 490" aria-label="Forging press shaping glowing steel beside a heat treatment furnace" role="img">
<defs>
<linearGradient id="steel"><stop stop-color="#59616c"/><stop offset=".2" stop-color="#a1acb8"/><stop offset=".42" stop-color="#f6f7fa"/><stop offset=".68" stop-color="#a4aab0"/><stop offset="1" stop-color="#444d57"/></linearGradient>
<linearGradient id="iron" x2=".9" y2=".6"><stop stop-color="#536170"/><stop offset="1" stop-color="#202733"/></linearGradient>
<linearGradient id="hot" x2="0" y2="1"><stop stop-color="#fffdad"/><stop offset=".3" stop-color="#ffb000"/><stop offset="1" stop-color="#ff4200"/></linearGradient>
<radialGradient id="flare"><stop stop-color="#fff89a"/><stop offset=".36" stop-color="#ff9200" stop-opacity=".9"/><stop offset="1" stop-color="#ff4900" stop-opacity="0"/></radialGradient>
<pattern id="caution" width="26" height="18" patternUnits="userSpaceOnUse" patternTransform="skewX(-30)"><rect width="26" height="18" fill="#ff7112"/><rect width="12" height="18" fill="#242b34"/></pattern>
<g id="bolt"><circle r="6" fill="#171e27"/><circle cy="-1" r="4" fill="#96a3ae"/><path d="M-2 1L2 -3" stroke="#3a444d" stroke-width="2"/></g>
<g id="column"><rect width="40" height="268" fill="url(#steel)"/><path d="M-5 0h50v40H-5zM-5 228h50v40H-5z" fill="url(#iron)"/><path d="M-5 36h50M-5 232h50" stroke="#ff6712" stroke-width="7"/></g>
</defs>
<circle cx="317" cy="264" r="213" fill="#4b3026"/><circle cx="317" cy="264" r="234" fill="none" stroke="#b16b36" stroke-dasharray="3 9"/>
<path fill="#1d3249" d="M16 394V245h37V133h19v111l96-48v49l114-49 213 40 74-40v44l108-55v209Z"/>
<path d="M50 238h25M50 221h25M50 204h25" stroke="#395069" stroke-width="6"/>
<ellipse cx="361" cy="421" rx="340" ry="34" fill="#222f40" opacity=".13"/>
<g transform="translate(443 216)">
<path d="M0 0l41-23h167l32 23v174l-31 21H0Z" fill="#1b222e"/>
<path d="M0 0l41-23h167l32 23Z" fill="#9ba4ae"/>
<rect width="209" height="195" fill="url(#iron)" rx="5"/>
<rect x="19" y="36" width="171" height="122" rx="8" fill="#141b24" stroke="#828c95" stroke-width="4"/>
<rect x="31" y="50" width="146" height="100" fill="#ff4200"/>
<rect x="42" y="61" width="124" height="85" fill="url(#hot)"/>
@for($n=0;$n<5;$n++)<path d="M54 {{68+$n*14}}h102" stroke="#fff197" stroke-width="5" stroke-linecap="round"/>@endfor
<path d="M30 144h147l22 23H8Z" fill="#732f21"/>
@for($n=0;$n<3;$n++)<rect x="29" y="{{145+$n*7}}" width="150" height="5" fill="#ff9030" rx="3"/>@endfor
<rect x="10" y="9" width="189" height="13" fill="url(#caution)"/>
<ellipse class="furnace" cx="104" cy="105" rx="126" ry="110" fill="url(#flare)" opacity=".5"/>
</g>
<path d="M132 111h268v287H132Z" fill="#2b3440"/>
<rect x="167" y="141" width="191" height="232" fill="#141b26"/>
@foreach([109,349] as $x)<use href="#column" x="{{$x}}" y="122"/>@endforeach
<path d="M191 74V37h134v37" fill="url(#steel)"/>
<rect x="178" y="23" width="159" height="23" rx="5" fill="url(#iron)"/>
<rect x="193" y="125" width="120" height="85" fill="url(#steel)"/>
<path d="M80 73l38-18h299l26 18v78l-29 14H80Z" fill="#161c25"/>
<path d="M80 73l38-18h299l26 18Z" fill="#a7b1bd"/>
<rect x="80" y="73" width="334" height="92" rx="4" fill="url(#iron)"/>
<rect x="93" y="131" width="307" height="17" fill="url(#caution)"/>
@foreach([104,390] as $x)<use href="#bolt" x="{{$x}}" y="100"/>@endforeach
<path d="M214 92h15l-10 23h-15zm23 0h15l-10 23h-15zm23 0h15l-10 23h-15z" fill="#ff7017"/>
<g class="ram">
<rect x="152" y="193" width="186" height="40" rx="4" fill="#ff6311"/>
<path fill="url(#steel)" d="M171 233h149l-21 33H192Z"/>
<rect x="184" y="260" width="122" height="19" rx="3" fill="#555865"/>
</g>
<path fill="url(#steel)" d="M187 309h116l32 48H154Z"/>
<rect x="157" y="349" width="182" height="32" fill="#303948"/>
<ellipse class="billet" cx="246" cy="296" rx="167" ry="91" fill="url(#flare)"/>
<rect x="161" y="280" width="169" height="30" rx="12" fill="url(#hot)" stroke="#ffcf53" stroke-width="2"/>
<path d="M168 286h152" stroke="#fffac5" stroke-width="4"/>
<g stroke="#ff991f" stroke-width="2.5" stroke-linecap="round" opacity="1">
    <path class="spark" opacity="0" style="--dx:-36px" d="M154 285l-9 -5m5 16l-12 1m20 7l-7 6"/>
    <path class="spark" opacity="0" style="--dx:38px" d="M336 290l12 -7m-9 14l14 2m-17 5l7 5"/>
</g><path d="M69 378l34-13h325v52l-23 17H69Z" fill="#141c26"/>
<rect x="69" y="378" width="336" height="56" rx="4" fill="url(#iron)"/>
@foreach([95,130,345,380] as $x)<use href="#bolt" x="{{$x}}" y="405"/>@endforeach
<rect x="162" y="393" width="153" height="15" fill="url(#caution)"/>
@foreach([0,1,2] as $j)
<g transform="translate({{434+72*$j}} {{427+7*($j%2)}})"><rect x="-43" y="-9" width="86" height="26" rx="10" fill="url(#steel)"/><ellipse cy="-9" rx="43" ry="14" fill="#aab6c2"/><ellipse cy="-9" rx="23" ry="8" fill="#303a46"/></g>
@endforeach
</svg>



