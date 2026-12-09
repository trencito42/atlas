<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Server;
use Illuminate\Support\Facades\Validator;

class TestServerValidation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:server-validation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test server IP validation';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing server IP validation...');
        
        // Test valid IP
        $validData = [
            'name' => 'Test Server',
            'ip' => '127.0.0.1',
            'port' => 27015,
            'game_type' => 'cs2',
        ];
        
        $validator = Validator::make($validData, [
            'name' => 'required|string|max:255',
            'ip' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'game_type' => 'required|in:minecraft,cs2,cs16,samp,ragemp,fivem',
        ]);
        
        if ($validator->passes()) {
            $this->info('✓ Valid IP format passes validation: ' . $validData['ip']);
        } else {
            $this->error('✗ Valid IP failed validation');
            $this->error(json_encode($validator->errors()));
        }
        
        // Test invalid IP formats
        $invalidIPs = [
            'http://127.0.0.1/',
            'https://127.0.0.1:27015/',
            '127.0.0.1:27015',
            'localhost',
            'not-an-ip',
        ];
        
        foreach ($invalidIPs as $invalidIP) {
            $invalidData = $validData;
            $invalidData['ip'] = $invalidIP;
            
            $validator = Validator::make($invalidData, [
                'name' => 'required|string|max:255',
                'ip' => 'required|ip',
                'port' => 'required|integer|min:1|max:65535',
                'game_type' => 'required|in:minecraft,cs2,cs16,samp,ragemp,fivem',
            ]);
            
            if ($validator->fails()) {
                $this->info("✓ Invalid IP correctly rejected: $invalidIP");
            } else {
                $this->error("✗ Invalid IP incorrectly accepted: $invalidIP");
            }
        }
        
        $this->info('Server validation test completed!');
    }
}
