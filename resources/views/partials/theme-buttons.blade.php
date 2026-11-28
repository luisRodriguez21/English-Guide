<button class="iconbtn" type="button" @click="$store.prefs.toggleBig()" :aria-pressed="$store.prefs.big.toString()" aria-pressed="false" aria-label="Letra grande" title="Letra grande">A<span style="font-size:1.3em">A</span></button>
<button class="iconbtn" type="button" @click="$store.prefs.toggleTheme()"
        :aria-label="$store.prefs.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
        :title="($store.prefs.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro') + ($store.prefs.theme ? '' : ' (ahora sigue al sistema)')"
        aria-label="Cambiar tema">
    <span x-show="!$store.prefs.dark">@include('partials.icon', ['name' => 'moon', 'size' => 22])</span>
    <span x-show="$store.prefs.dark" x-cloak>@include('partials.icon', ['name' => 'sun', 'size' => 22])</span>
</button>
