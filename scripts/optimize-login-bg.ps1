Add-Type -AssemblyName System.Drawing

$src = "./public/login-sipadi/img/background.jpg"
$dst = "./public/login-sipadi/img/background-optimized.jpg"

$img = [System.Drawing.Image]::FromFile($src)
$targetWidth = 1920

if ($img.Width -gt $targetWidth) {
    $targetHeight = [int]([math]::Round($img.Height * ($targetWidth / $img.Width)))
    $bmp = New-Object System.Drawing.Bitmap $targetWidth, $targetHeight
    $gfx = [System.Drawing.Graphics]::FromImage($bmp)
    $gfx.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gfx.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gfx.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
    $gfx.DrawImage($img, 0, 0, $targetWidth, $targetHeight)

    $encoder = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq "image/jpeg" }
    $params = New-Object System.Drawing.Imaging.EncoderParameters 1
    $params.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter ([System.Drawing.Imaging.Encoder]::Quality), 75L

    $bmp.Save($dst, $encoder, $params)
    $gfx.Dispose()
    $bmp.Dispose()
} else {
    $encoder = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq "image/jpeg" }
    $params = New-Object System.Drawing.Imaging.EncoderParameters 1
    $params.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter ([System.Drawing.Imaging.Encoder]::Quality), 75L

    $img.Save($dst, $encoder, $params)
}

$img.Dispose()
Get-Item $dst | Select-Object Name, Length
