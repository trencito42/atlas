{{-- Per-server SourceBans++ connection fields (module gaming.sourcebans). $server is null on create. --}}
            <!-- SourceBans++ Database (per server, optional) -->
            <div class="mt-8 border-t border-zinc-700 pt-6">
                <h3 class="text-lg font-semibold text-white mb-2">SourceBans++ Database (optional)</h3>
                <p class="text-zinc-400 text-sm mb-4">If this server has its own SourceBans++ database, enter the read-only credentials here. Leave blank to keep unchanged.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="sb_db_host" class="block text-sm font-medium text-zinc-300 mb-2">Host</label>
                        <input type="text" name="sb_db_host" id="sb_db_host" value="{{ old('sb_db_host', $server?->sb_db_host) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" placeholder="127.0.0.1">
                    </div>
                    <div>
                        <label for="sb_db_port" class="block text-sm font-medium text-zinc-300 mb-2">Port</label>
                        <input type="number" name="sb_db_port" id="sb_db_port" value="{{ old('sb_db_port', $server?->sb_db_port ?? 3306) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_database" class="block text-sm font-medium text-zinc-300 mb-2">Database</label>
                        <input type="text" name="sb_db_database" id="sb_db_database" value="{{ old('sb_db_database', $server?->sb_db_database) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_username" class="block text-sm font-medium text-zinc-300 mb-2">Username</label>
                        <input type="text" name="sb_db_username" id="sb_db_username" value="{{ old('sb_db_username', $server?->sb_db_username) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_password" class="block text-sm font-medium text-zinc-300 mb-2">Password</label>
                        <input type="password" name="sb_db_password" id="sb_db_password"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" autocomplete="new-password" placeholder="Leave blank to keep current">
                        @if($server?->sb_db_password)
                            <p class="text-xs text-zinc-500 mt-1">A password is already set. Enter a new one to replace it.</p>
                        @endif
                    </div>
                    <div>
                        <label for="sb_db_prefix" class="block text-sm font-medium text-zinc-300 mb-2">Table prefix</label>
                        <input type="text" name="sb_db_prefix" id="sb_db_prefix" value="{{ old('sb_db_prefix', $server?->sb_db_prefix ?? 'sb_') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                    <div>
                        <label for="sb_sid" class="block text-sm font-medium text-zinc-300 mb-2">SourceBans Server ID (sid)</label>
                        <input type="number" name="sb_sid" id="sb_sid" value="{{ old('sb_sid', $server?->sb_sid) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <p class="text-xs text-zinc-500 mt-4">Note: Only read permissions are required. We will connect using a runtime connection dedicated to this server.</p>
            </div>
