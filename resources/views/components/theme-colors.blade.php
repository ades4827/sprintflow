<style>
    :root {
@foreach($palettes as $name => $shades)
@foreach($shades as $shade => $rgb)
        --color-{{ $name }}-{{ $shade }}: rgb({{ $rgb }});
@endforeach
@endforeach
    }
</style>
