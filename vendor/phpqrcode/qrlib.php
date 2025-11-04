<?php
/**
 * QR Code Generator for Restaurant System
 * Simplified version for QR code generation
 */

// QR Code Error Correction Levels
define('QR_ECLEVEL_L', 0);
define('QR_ECLEVEL_M', 1);
define('QR_ECLEVEL_Q', 2);
define('QR_ECLEVEL_H', 3);

class QRcode {
    
    /**
     * Generate QR Code and save as PNG
     * @param string $text Text to encode
     * @param string $outfile Output file path
     * @param int $level Error correction level
     * @param int $size Size of QR code
     * @param int $margin Margin around QR code
     */
    public static function png($text, $outfile = false, $level = QR_ECLEVEL_M, $size = 8, $margin = 2) {
        // For production, you would integrate with a proper QR library
        // This is a simplified version using Google Charts API as fallback
        
        $qrUrl = self::generateQRUrl($text, $size);
        
        if ($outfile) {
            // Download QR code image and save
            $imageData = @file_get_contents($qrUrl);
            if ($imageData !== false) {
                $result = file_put_contents($outfile, $imageData);
                return $result !== false;
            } else {
                // Fallback: Create a simple placeholder image
                return self::createPlaceholderQR($text, $outfile, $size);
            }
        } else {
            // Output directly
            header('Content-Type: image/png');
            readfile($qrUrl);
            return true;
        }
    }
    
    /**
     * Generate QR code URL using external service
     */
    private static function generateQRUrl($text, $size = 8) {
        $encodedText = urlencode($text);
        $dimension = $size * 20; // Convert size to pixels
        
        // Using qr-server.com as it's free and reliable
        return "https://api.qrserver.com/v1/create-qr-code/?size={$dimension}x{$dimension}&data={$encodedText}";
    }
    
    /**
     * Create a placeholder QR image with text
     */
    private static function createPlaceholderQR($text, $outfile, $size = 8) {
        $dimension = $size * 20;
        
        // Create a simple image with GD
        if (extension_loaded('gd')) {
            $img = imagecreate($dimension, $dimension);
            
            // Colors
            $white = imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            $gray = imagecolorallocate($img, 128, 128, 128);
            
            // Background
            imagefill($img, 0, 0, $white);
            
            // Draw border
            imagerectangle($img, 0, 0, $dimension-1, $dimension-1, $black);
            
            // Draw simple pattern
            for ($x = 10; $x < $dimension-10; $x += 20) {
                for ($y = 10; $y < $dimension-10; $y += 20) {
                    if (($x + $y) % 40 == 0) {
                        imagefilledrectangle($img, $x, $y, $x+15, $y+15, $black);
                    }
                }
            }
            
            // Add text (QR placeholder)
            $fontSize = max(2, min(5, $size));
            $textX = ($dimension - strlen('QR') * imagefontwidth($fontSize)) / 2;
            $textY = $dimension / 2;
            imagestring($img, $fontSize, $textX, $textY, 'QR', $gray);
            
            // Save image
            $result = imagepng($img, $outfile);
            imagedestroy($img);
            
            return $result;
        } else {
            // GD not available, create a simple text file as fallback
            $content = "QR Code for: " . $text . "\n";
            $content .= "URL: " . self::generateQRUrl($text, $size) . "\n";
            $content .= "Generated: " . date('Y-m-d H:i:s') . "\n";
            
            return file_put_contents($outfile . '.txt', $content) !== false;
        }
    }
    
    /**
     * Get QR code as base64 data URL
     */
    public static function getDataUrl($text, $size = 8) {
        $qrUrl = self::generateQRUrl($text, $size);
        $imageData = @file_get_contents($qrUrl);
        
        if ($imageData !== false) {
            $base64 = base64_encode($imageData);
            return 'data:image/png;base64,' . $base64;
        }
        
        return false;
    }
    
    /**
     * Validate if QR code can be generated
     */
    public static function validate($text) {
        if (empty($text)) {
            return false;
        }
        
        // Basic validation
        if (strlen($text) > 4296) { // QR code limit
            return false;
        }
        
        return true;
    }
}

/**
 * QR Image class for additional functionality
 */
class QRimage {
    
    /**
     * Create QR code with logo overlay
     */
    public static function pngWithLogo($text, $outfile, $logo = null, $level = QR_ECLEVEL_M, $size = 8) {
        // First generate base QR code
        if (!QRcode::png($text, $outfile, $level, $size)) {
            return false;
        }
        
        // If logo provided and GD available, overlay it
        if ($logo && extension_loaded('gd') && file_exists($logo)) {
            return self::overlayLogo($outfile, $logo);
        }
        
        return true;
    }
    
    /**
     * Overlay logo on QR code
     */
    private static function overlayLogo($qrPath, $logoPath) {
        try {
            // Load images
            $qr = imagecreatefrompng($qrPath);
            $logoExt = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            
            switch ($logoExt) {
                case 'png':
                    $logo = imagecreatefrompng($logoPath);
                    break;
                case 'jpg':
                case 'jpeg':
                    $logo = imagecreatefromjpeg($logoPath);
                    break;
                case 'gif':
                    $logo = imagecreatefromgif($logoPath);
                    break;
                default:
                    return false;
            }
            
            if (!$qr || !$logo) {
                return false;
            }
            
            // Get dimensions
            $qrWidth = imagesx($qr);
            $qrHeight = imagesy($qr);
            $logoWidth = imagesx($logo);
            $logoHeight = imagesy($logo);
            
            // Calculate logo size (max 20% of QR code)
            $maxLogoSize = min($qrWidth, $qrHeight) * 0.2;
            $logoScale = min($maxLogoSize / $logoWidth, $maxLogoSize / $logoHeight);
            
            $newLogoWidth = $logoWidth * $logoScale;
            $newLogoHeight = $logoHeight * $logoScale;
            
            // Position logo in center
            $logoX = ($qrWidth - $newLogoWidth) / 2;
            $logoY = ($qrHeight - $newLogoHeight) / 2;
            
            // Create white background for logo
            $white = imagecolorallocate($qr, 255, 255, 255);
            $padding = 5;
            imagefilledrectangle($qr, 
                $logoX - $padding, 
                $logoY - $padding, 
                $logoX + $newLogoWidth + $padding, 
                $logoY + $newLogoHeight + $padding, 
                $white
            );
            
            // Overlay logo
            imagecopyresampled($qr, $logo, 
                $logoX, $logoY, 0, 0, 
                $newLogoWidth, $newLogoHeight, 
                $logoWidth, $logoHeight
            );
            
            // Save result
            $result = imagepng($qr, $qrPath);
            
            // Cleanup
            imagedestroy($qr);
            imagedestroy($logo);
            
            return $result;
            
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * QR Tools for utilities
 */
class QRtools {
    
    /**
     * Generate multiple QR codes
     */
    public static function generateBatch($data, $outputDir, $prefix = 'qr_') {
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        
        $results = [];
        
        foreach ($data as $index => $text) {
            $filename = $outputDir . '/' . $prefix . $index . '.png';
            $success = QRcode::png($text, $filename);
            $results[] = [
                'text' => $text,
                'file' => $filename,
                'success' => $success
            ];
        }
        
        return $results;
    }
    
    /**
     * Create QR code with custom styling
     */
    public static function styledQR($text, $outfile, $options = []) {
        $defaults = [
            'size' => 8,
            'level' => QR_ECLEVEL_M,
            'margin' => 2,
            'foreground' => '#000000',
            'background' => '#FFFFFF'
        ];
        
        $options = array_merge($defaults, $options);
        
        // Generate basic QR first
        if (!QRcode::png($text, $outfile, $options['level'], $options['size'], $options['margin'])) {
            return false;
        }
        
        // Apply styling if GD is available
        if (extension_loaded('gd') && ($options['foreground'] !== '#000000' || $options['background'] !== '#FFFFFF')) {
            return self::recolorQR($outfile, $options['foreground'], $options['background']);
        }
        
        return true;
    }
    
    /**
     * Recolor QR code
     */
    private static function recolorQR($filepath, $foreground, $background) {
        try {
            $img = imagecreatefrompng($filepath);
            if (!$img) return false;
            
            // Convert hex colors to RGB
            $fgRGB = self::hexToRgb($foreground);
            $bgRGB = self::hexToRgb($background);
            
            if (!$fgRGB || !$bgRGB) return false;
            
            // Get image dimensions
            $width = imagesx($img);
            $height = imagesy($img);
            
            // Create new colored image
            $newImg = imagecreatetruecolor($width, $height);
            $newFg = imagecolorallocate($newImg, $fgRGB[0], $fgRGB[1], $fgRGB[2]);
            $newBg = imagecolorallocate($newImg, $bgRGB[0], $bgRGB[1], $bgRGB[2]);
            
            // Process each pixel
            for ($x = 0; $x < $width; $x++) {
                for ($y = 0; $y < $height; $y++) {
                    $pixelColor = imagecolorat($img, $x, $y);
                    $rgb = imagecolorsforindex($img, $pixelColor);
                    
                    // Determine if pixel is foreground (dark) or background (light)
                    $brightness = ($rgb['red'] + $rgb['green'] + $rgb['blue']) / 3;
                    $color = $brightness < 128 ? $newFg : $newBg;
                    
                    imagesetpixel($newImg, $x, $y, $color);
                }
            }
            
            // Save recolored image
            $result = imagepng($newImg, $filepath);
            
            // Cleanup
            imagedestroy($img);
            imagedestroy($newImg);
            
            return $result;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Convert hex color to RGB array
     */
    private static function hexToRgb($hex) {
        $hex = ltrim($hex, '#');
        
        if (strlen($hex) !== 6) {
            return false;
        }
        
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2))
        ];
    }
}

// Compatibility functions
if (!function_exists('qr_png')) {
    function qr_png($text, $outfile = false, $level = QR_ECLEVEL_M, $size = 8, $margin = 2) {
        return QRcode::png($text, $outfile, $level, $size, $margin);
    }
}
?>