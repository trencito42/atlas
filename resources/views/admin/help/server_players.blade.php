<h3 class="text-white font-semibold mb-2">Server Players Widget Settings</h3>
<div class="space-y-2">
    <p class="text-zinc-300 text-sm">This widget displays players currently online on community game servers.</p>
    <div class="bg-zinc-800 p-3 rounded font-mono text-xs text-orange-300 whitespace-pre">
{
    "max_players": 6,    // Maximum players to show per server
    "max_servers": 0     // Maximum servers to show (0 = all)
}
    </div>
    <ul class="list-disc list-inside text-zinc-300 text-sm">
        <li><strong>max_players</strong>: Number of players to show per server before displaying a "more" link. Default: 6</li>
        <li><strong>max_servers</strong>: Number of servers to show. Set to 0 to show all active servers. Default: 0</li>
    </ul>
</div>