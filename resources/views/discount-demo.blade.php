<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Discounts Package Demo</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { color: #2c3e50; margin-bottom: 10px; }
        .subtitle { color: #7f8c8d; margin-bottom: 30px; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .card h2 { color: #2c3e50; margin-bottom: 20px; font-size: 1.5em; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .discount-item { background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #3498db; }
        .discount-item h3 { color: #2c3e50; margin-bottom: 8px; }
        .discount-item p { color: #7f8c8d; font-size: 0.9em; margin-bottom: 5px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 0.85em; font-weight: bold; margin-right: 5px; }
        .badge-percentage { background: #3498db; color: white; }
        .badge-fixed { background: #27ae60; color: white; }
        .badge-active { background: #27ae60; color: white; }
        .badge-inactive { background: #e74c3c; color: white; }
        .badge-expired { background: #e67e22; color: white; }
        .badge-revoked { background: #95a5a6; color: white; }
        button, .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 0.9em; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; }
        .btn-sm { padding: 6px 12px; font-size: 0.85em; }
        form { display: inline; }
        input[type="number"] { padding: 10px; border: 1px solid #ddd; border-radius: 6px; width: 200px; margin-right: 10px; }
        select { padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-right: 10px; }
        .result-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 8px; margin-top: 20px; }
        .result-box h3 { margin-bottom: 15px; }
        .result-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .result-item:last-child { border-bottom: none; }
        .result-label { font-weight: 600; }
        .result-value { font-size: 1.2em; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #34495e; color: white; padding: 12px; text-align: left; }
        table td { padding: 12px; border-bottom: 1px solid #ddd; }
        table tr:hover { background: #f8f9fa; }
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-number { font-size: 2.5em; font-weight: bold; }
        .stat-label { font-size: 0.9em; opacity: 0.9; }
        
        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal.active { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
        .modal-header { margin-bottom: 20px; }
        .modal-header h3 { color: #e74c3c; font-size: 1.5em; }
        .modal-body { margin-bottom: 25px; color: #555; line-height: 1.6; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; }
        .modal-info { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; border-radius: 4px; }
        
        /* Assign Modal Styles */
        .user-select-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin: 15px 0; }
        .user-option { padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .user-option:hover { border-color: #3498db; background: #f8f9fa; }
        .user-option.selected { border-color: #3498db; background: #e3f2fd; }
        .user-option input[type="radio"] { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎉 User Discounts Package Demo</h1>
        <p class="subtitle">Testing the Laravel User Discounts Package with Multi-User Support</p>
        
        <!-- User Selector -->
        <div class="card" style="margin-bottom: 20px;">
            <h2>👤 Select User</h2>
            <form action="{{ route('discount.demo') }}" method="GET" style="display: flex; align-items: center; gap: 10px;">
                <select name="user_id" onchange="this.form.submit()" style="flex: 1; max-width: 300px;">
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $selectedUser->id == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->email }})
                        </option>
                    @endforeach
                </select>
                <span style="color: #7f8c8d;">Currently viewing: <strong>{{ $selectedUser->name }}</strong></span>
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif

        @if(session('info'))
            <div class="alert alert-info">ℹ️ {{ session('info') }}</div>
        @endif

        @if(session('original_amount'))
            <div class="result-box">
                <h3>💰 Discount Application Result</h3>
                <div class="result-item">
                    <span class="result-label">Original Amount:</span>
                    <span class="result-value">${{ number_format(session('original_amount'), 2) }}</span>
                </div>
                <div class="result-item">
                    <span class="result-label">Final Amount:</span>
                    <span class="result-value">${{ number_format(session('final_amount'), 2) }}</span>
                </div>
                <div class="result-item">
                    <span class="result-label">You Saved:</span>
                    <span class="result-value" style="color: #2ecc71;">${{ number_format(session('savings'), 2) }}</span>
                </div>
            </div>
        @endif

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number">{{ $discounts->count() }}</div>
                <div class="stat-label">Total Discounts</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $userDiscounts->count() }}</div>
                <div class="stat-label">Assigned to User</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $audits->count() }}</div>
                <div class="stat-label">Recent Actions</div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 20px;">
            <h2>🚀 Quick Actions</h2>
            <div class="action-buttons">
                <form action="{{ route('discount.create-samples') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-warning">Create Sample Discounts</button>
                </form>
                
                <form action="{{ route('discount.apply') }}" method="POST" style="display: flex; align-items: center;">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">
                    <input type="number" name="amount" placeholder="Enter amount" value="100" step="0.01" required>
                    <button type="submit" class="btn btn-success">Apply Discounts</button>
                </form>
            </div>
        </div>

        <div class="grid">
            <div class="card">
                <h2>📋 Available Discounts</h2>
                @forelse($discounts as $discount)
                    <div class="discount-item">
                        <h3>{{ $discount->name }}</h3>
                        <p>{{ $discount->description }}</p>
                        <p>
                            <span class="badge badge-{{ $discount->type === 'percentage' ? 'percentage' : 'fixed' }}">
                                {{ $discount->type === 'percentage' ? $discount->value . '%' : '$' . $discount->value }}
                            </span>
                            <span class="badge badge-{{ $discount->is_active ? 'active' : 'inactive' }}">
                                {{ $discount->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            @if($discount->expires_at && $discount->expires_at->isPast())
                                <span class="badge badge-expired">Expired</span>
                            @endif
                            @if($discount->usage_limit_per_user)
                                <span class="badge" style="background: #95a5a6; color: white;">
                                    Limit: {{ $discount->usage_limit_per_user }}
                                </span>
                            @endif
                        </p>
                        <div style="margin-top: 10px;">
                            <button type="button" class="btn btn-primary btn-sm" onclick="openAssignModal({{ $discount->id }}, '{{ $discount->name }}')">
                                Assign to User
                            </button>
                            <form action="{{ route('discount.check-eligibility') }}" method="POST">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">
                                <input type="hidden" name="discount_id" value="{{ $discount->id }}">
                                <button type="submit" class="btn btn-success btn-sm">Check Eligibility</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p style="color: #7f8c8d;">No discounts available. Create sample discounts to get started!</p>
                @endforelse
            </div>

            <div class="card">
                <h2>👤 User's Assigned Discounts</h2>
                @forelse($userDiscounts as $userDiscount)
                    <div class="discount-item">
                        <h3>{{ $userDiscount->discount->name }}</h3>
                        <p>
                            <span class="badge badge-{{ $userDiscount->discount->type === 'percentage' ? 'percentage' : 'fixed' }}">
                                {{ $userDiscount->discount->type === 'percentage' ? $userDiscount->discount->value . '%' : '$' . $userDiscount->discount->value }}
                            </span>
                            @if($userDiscount->revoked_at)
                                <span class="badge badge-revoked">Revoked</span>
                            @endif
                            <span class="badge" style="background: #3498db; color: white;">
                                Used: {{ $userDiscount->usage_count }}
                            </span>
                        </p>
                        <p style="font-size: 0.85em; color: #7f8c8d;">
                            Assigned: {{ $userDiscount->assigned_at->format('M d, Y H:i') }}
                            @if($userDiscount->revoked_at)
                                <br>Revoked: {{ $userDiscount->revoked_at->format('M d, Y H:i') }}
                            @endif
                        </p>
                        <div style="margin-top: 10px; display: flex; gap: 5px;">
                            @if(!$userDiscount->revoked_at)
                                <!-- Active discount: can revoke or permanently remove -->
                                <form action="{{ route('discount.revoke') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">
                                    <input type="hidden" name="discount_id" value="{{ $userDiscount->discount_id }}">
                                    <button type="submit" class="btn btn-warning btn-sm" title="Temporarily disable (can be reactivated)">
                                        🔒 Revoke
                                    </button>
                                </form>
                                <button type="button" class="btn btn-danger btn-sm" title="Permanently remove" 
                                    onclick="openUnassignModal({{ $userDiscount->discount_id }}, '{{ addslashes($userDiscount->discount->name) }}', {{ $selectedUser->id }}, '{{ addslashes($selectedUser->name) }}')">
                                    🗑️ Unassign
                                </button>
                            @else
                                <!-- Revoked discount: can reactivate or permanently remove -->
                                <form action="{{ route('discount.unrevoke') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">
                                    <input type="hidden" name="discount_id" value="{{ $userDiscount->discount_id }}">
                                    <button type="submit" class="btn btn-success btn-sm" title="Reactivate this discount">
                                        🔓 Reactivate
                                    </button>
                                </form>
                                <button type="button" class="btn btn-danger btn-sm" title="Permanently remove" 
                                    onclick="openUnassignModal({{ $userDiscount->discount_id }}, '{{ addslashes($userDiscount->discount->name) }}', {{ $selectedUser->id }}, '{{ addslashes($selectedUser->name) }}')">
                                    🗑️ Unassign
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p style="color: #7f8c8d;">No discounts assigned to this user yet.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <h2>📊 Recent Audit Trail</h2>
            <table>
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Discount</th>
                        <th>Original Amount</th>
                        <th>Final Amount</th>
                        <th>Savings</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($audits as $audit)
                        <tr>
                            <td>
                                <span class="badge" style="background: 
                                    {{ $audit->action === 'assigned' ? '#3498db' : ($audit->action === 'applied' ? '#27ae60' : '#e74c3c') }}; 
                                    color: white;">
                                    {{ ucfirst($audit->action) }}
                                </span>
                            </td>
                            <td>{{ $audit->discount->name }}</td>
                            <td>{{ $audit->original_amount ? '$' . number_format($audit->original_amount, 2) : '-' }}</td>
                            <td>{{ $audit->final_amount ? '$' . number_format($audit->final_amount, 2) : '-' }}</td>
                            <td>{{ $audit->discount_amount ? '$' . number_format($audit->discount_amount, 2) : '-' }}</td>
                            <td>{{ $audit->created_at->format('M d, Y H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #7f8c8d;">No audit records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>


        <div class="card">
            <h2>📊 User Activity Log</h2>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Activity</th>
                        <th>Description</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $activity)
                        <tr>
                            <td>{{ $activity->created_at->format('M d, H:i:s') }}</td>
                            <td>
                                <span class="badge" style="background: 
                                    {{ $activity->activity_type === 'assigned' ? '#3498db' : 
                                       ($activity->activity_type === 'applied' ? '#27ae60' : 
                                       ($activity->activity_type === 'revoked' ? '#e74c3c' : '#f39c12')) }}; 
                                    color: white;">
                                    {{ ucfirst($activity->activity_type) }}
                                </span>
                            </td>
                            <td>{{ $activity->description }}</td>
                            <td style="font-size: 0.85em; color: #7f8c8d;">
                                @if($activity->data)
                                    @if(isset($activity->data['savings']))
                                        Saved: ${{ number_format($activity->data['savings'], 2) }}
                                    @elseif(isset($activity->data['discount_code']))
                                        Code: {{ $activity->data['discount_code'] }}
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: #7f8c8d;">No activities yet for this user.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


    <!-- Assign Discount Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📋 Assign Discount</h3>
            </div>
            <div class="modal-body">
                <p><strong>Discount:</strong> <span id="assignDiscountName"></span></p>
                <p style="margin-top: 15px; margin-bottom: 10px;"><strong>Select User:</strong></p>
                <form id="assignForm" action="{{ route('discount.assign') }}" method="POST">
                    @csrf
                    <input type="hidden" name="discount_id" id="assignDiscountId">
                    <div class="user-select-grid">
                        @foreach($users as $user)
                            <label class="user-option">
                                <input type="radio" name="user_id" value="{{ $user->id }}" required>
                                <div>
                                    <strong>{{ $user->name }}</strong><br>
                                    <small style="color: #7f8c8d;">{{ $user->email }}</small>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm" style="background: #95a5a6; color: white;" onclick="closeAssignModal()">Cancel</button>
                <button type="submit" form="assignForm" class="btn btn-primary btn-sm">Assign Discount</button>
            </div>
        </div>
    </div>

    <!-- Unassign Confirmation Modal -->
    <div id="unassignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>⚠️ Confirm Unassign</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to permanently remove this discount?</p>
                <div class="modal-info">
                    <strong>Discount:</strong> <span id="unassignDiscountName"></span><br>
                    <strong>User:</strong> <span id="unassignUserName"></span>
                </div>
                <p style="color: #e74c3c; font-weight: bold;">⚠️ This action cannot be undone!</p>
                <p style="color: #7f8c8d; font-size: 0.9em;">The discount will be permanently removed from this user. All usage history will be deleted.</p>
                <form id="unassignForm" action="{{ route('discount.unassign') }}" method="POST">
                    @csrf
                    <input type="hidden" name="discount_id" id="unassignDiscountId">
                    <input type="hidden" name="user_id" id="unassignUserId">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm" style="background: #95a5a6; color: white;" onclick="closeUnassignModal()">Cancel</button>
                <button type="submit" form="unassignForm" class="btn btn-danger btn-sm">Yes, Permanently Remove</button>
            </div>
        </div>
    </div>

    <script>
        // Assign Modal Functions
        function openAssignModal(discountId, discountName) {
            document.getElementById('assignDiscountId').value = discountId;
            document.getElementById('assignDiscountName').textContent = discountName;
            document.getElementById('assignModal').classList.add('active');
            
            // Add click handlers to user options
            document.querySelectorAll('.user-option').forEach(option => {
                option.addEventListener('click', function() {
                    document.querySelectorAll('.user-option').forEach(o => o.classList.remove('selected'));
                    this.classList.add('selected');
                    this.querySelector('input[type="radio"]').checked = true;
                });
            });
        }

        function closeAssignModal() {
            document.getElementById('assignModal').classList.remove('active');
            document.getElementById('assignForm').reset();
            document.querySelectorAll('.user-option').forEach(o => o.classList.remove('selected'));
        }

        // Unassign Modal Functions
        function openUnassignModal(discountId, discountName, userId, userName) {
            document.getElementById('unassignDiscountId').value = discountId;
            document.getElementById('unassignUserId').value = userId;
            document.getElementById('unassignDiscountName').textContent = discountName;
            document.getElementById('unassignUserName').textContent = userName;
            document.getElementById('unassignModal').classList.add('active');
        }

        function closeUnassignModal() {
            document.getElementById('unassignModal').classList.remove('active');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeAssignModal();
                closeUnassignModal();
            }
        }

        // Close modals with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAssignModal();
                closeUnassignModal();
            }
        });
    </script>
