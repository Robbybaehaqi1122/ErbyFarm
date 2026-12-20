<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <link rel="icon" type="image/png" href="{{ asset('images/poultryos-icon.png') }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PoultryOS | Smart Poultry Farming</title>
  <link rel="stylesheet" href="{{ asset('loader.css') }}" />
  @vite(['resources/js/main.js'])
</head>
<body>
  <div id="app">
    <div id="loading-bg" role="status" aria-label="PoultryOS sedang dimuat">
      <div class="poultry-loader-ring">
        <img src="{{ asset('images/poultryos-icon.png') }}" alt="" class="poultry-loader-icon" width="66" height="66" />
      </div>
      <div class="poultry-loader-brand">Poultry<span>OS</span></div>
      <p class="poultry-loader-caption">Preparing your smart farm<span class="poultry-loader-dots">...</span></p>
    </div>
  </div>
</body>
</html>
