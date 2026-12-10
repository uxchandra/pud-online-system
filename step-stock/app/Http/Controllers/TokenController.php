<?php

namespace App\Http\Controllers;

use App\Models\Token;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TokenController extends Controller
{
    // Posisi digit untuk pass code (current)
    const PASS_POSITIONS = [16, 5, 11, 21, 13];
    
    // Posisi digit untuk next code
    const NEXT_POSITIONS = [31, 7, 25, 17, 4];
    
    /**
     * Extract pass code dari token 32 digit
     */
    private function extractPassCode($token)
    {
        if (strlen($token) !== 32) {
            return null;
        }
        
        $passCode = '';
        foreach (self::PASS_POSITIONS as $position) {
            $passCode .= $token[$position - 1];
        }
        
        return $passCode;
    }
    
    /**
     * Extract next code dari token 32 digit
     */
    private function extractNextCode($token)
    {
        if (strlen($token) !== 32) {
            return null;
        }
        
        $nextCode = '';
        foreach (self::NEXT_POSITIONS as $position) {
            $nextCode .= $token[$position - 1];
        }
        
        return $nextCode;
    }
    
    
    /**
     * Validasi dan update token sistem
     */
    public function validateToken(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required|string|size:32'
            ]);
            
            $inputToken = $request->token;
            
            // Extract next code dari token yang diinput
            $newNextCode = $this->extractNextCode($inputToken);
            
            if (!$newNextCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token tidak valid'
                ]);
            }
            
            // Update atau create record token
            $tokenRecord = Token::first();
            if ($tokenRecord) {
                $tokenRecord->update([
                    'next_code' => $newNextCode,
                    'expired_at' => Carbon::now()->addYear()
                ]);
            } else {
                Token::create([
                    'next_code' => $newNextCode,
                    'expired_at' => Carbon::now()->addYear()
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Token berhasil divalidasi',
                'expired_at' => Carbon::now()->addYear()->format('d/m/Y')
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error validating token: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem'
            ]);
        }
    }
    
}