<!DOCTYPE html>
<html lang="{{ $loc }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $title }}</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 0;">
  <div style="max-width: 580px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden;">
    <div style="background: #D1832C; padding: 28px 36px;">
      <h1 style="margin: 0; color: #fff; font-size: 20px;">{{ $title }}</h1>
    </div>
    <div style="padding: 28px 36px; font-size: 14px; color: #444; line-height: 1.7;">
      <p>{{ $tx['hello'] }}, <strong>{{ $reg->name }}</strong>!</p>
      <p>{{ $tx['intro'] }}</p>
      <p><strong>{{ $tx['when'] }}:</strong> {{ $when }}<br>
         <strong>{{ $tx['where'] }}:</strong> {{ $where }}</p>
      @if($link)
        <p><strong>{{ $tx['link'] }}:</strong><br><a href="{{ $link }}" style="color: #D1832C;">{{ $link }}</a></p>
      @endif
      <p>{{ $tx['calendar'] }}</p>
      <p><a href="{{ $url }}" style="display: inline-block; background: #D1832C; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 6px;">{{ $tx['details'] }}</a></p>
    </div>
    <div style="background: #f9f9f9; padding: 16px 36px; font-size: 12px; color: #999; border-top: 1px solid #eee;">{{ $tx['footer'] }}</div>
  </div>
</body>
</html>
