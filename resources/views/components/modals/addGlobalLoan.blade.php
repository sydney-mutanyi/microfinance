<div class="modal fade" id="addGlobalLoanModal" tabindex="-1" role="dialog" aria-labelledby="addGlobalLoanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden;">
            <style>
                /* ── Premium Form System ── */
                .loan-form-section {
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 24px;
                    margin-bottom: 20px;
                }
                .loan-form-section-title {
                    font-size: 14px;
                    font-weight: 800;
                    color: #0f172a;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    margin-bottom: 20px;
                    padding-bottom: 12px;
                    border-bottom: 2px solid #f1f5f9;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .loan-form-section-title i {
                    color: #10b981;
                    font-size: 15px;
                }
                .glm-form-group {
                    margin-bottom: 20px;
                }
                .glm-label {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    font-size: 13.5px;
                    font-weight: 700;
                    color: #1e293b;
                    margin-bottom: 8px;
                }
                .glm-label .label-icon {
                    width: 28px;
                    height: 28px;
                    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
                    border-radius: 8px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 12px;
                    color: #059669;
                    flex-shrink: 0;
                }
                .glm-input {
                    width: 100%;
                    padding: 13px 16px;
                    border-radius: 12px;
                    border: 2px solid #cbd5e1;
                    background: #ffffff;
                    font-size: 15px;
                    color: #0f172a;
                    font-weight: 500;
                    transition: all 0.25s ease;
                    -webkit-appearance: none;
                    appearance: none;
                }
                .glm-input::placeholder {
                    color: #94a3b8;
                    font-weight: 400;
                }
                .glm-input:focus {
                    outline: none;
                    border-color: #10b981;
                    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12), 0 1px 3px rgba(0,0,0,0.08);
                    background: #ffffff;
                }
                .glm-input[readonly] {
                    background: #f1f5f9;
                    border-color: #e2e8f0;
                    color: #64748b;
                    cursor: not-allowed;
                }
                select.glm-input {
                    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
                    background-repeat: no-repeat;
                    background-position: right 16px center;
                    padding-right: 40px;
                }
                .glm-input-hint {
                    font-size: 12px;
                    color: #94a3b8;
                    margin-top: 6px;
                    font-weight: 500;
                }
                .glm-submit-btn {
                    width: 100%;
                    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                    color: #ffffff;
                    border: none;
                    padding: 16px;
                    border-radius: 14px;
                    font-size: 16px;
                    font-weight: 700;
                    cursor: pointer;
                    transition: all 0.3s;
                    box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.35);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    gap: 10px;
                    margin-top: 8px;
                    letter-spacing: 0.3px;
                }
                .glm-submit-btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 15px 30px -5px rgba(16, 185, 129, 0.45);
                }
                .glm-submit-btn:active {
                    transform: translateY(0);
                }
                /* Warning-themed input for fee */
                .glm-input.warning-input {
                    border-color: #f59e0b;
                    background: #fffbeb;
                }
                .glm-input.warning-input:focus {
                    border-color: #d97706;
                    box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.12);
                }
                .glm-label.warning-label .label-icon {
                    background: linear-gradient(135deg, #fef3c7, #fde68a);
                    color: #d97706;
                }
                /* File upload area */
                .glm-file-upload {
                    width: 100%;
                    padding: 14px 16px;
                    border-radius: 12px;
                    border: 2px dashed #cbd5e1;
                    background: #fafbfc;
                    font-size: 14px;
                    color: #64748b;
                    transition: all 0.25s ease;
                    cursor: pointer;
                }
                .glm-file-upload:hover {
                    border-color: #10b981;
                    background: #f0fdf4;
                }
                @media (max-width: 768px) {
                    #addGlobalLoanModal .modal-dialog { margin: 10px; max-width: calc(100% - 20px); }
                    #addGlobalLoanModal .modal-body { padding: 16px !important; }
                    .loan-form-section { padding: 16px; }
                    .glm-input { font-size: 16px; padding: 14px 14px; } /* Prevent iOS zoom */
                }
            </style>

            <div class="modal-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; border-bottom: none; padding: 24px 32px;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 42px; height: 42px; background: rgba(16,185,129,0.15); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #34d399;">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold" id="addGlobalLoanModalLabel" style="font-size: 1.3em; letter-spacing: -0.5px; margin: 0; color: #fff;">New Loan Application</h5>
                        <p style="margin: 2px 0 0; font-size: 13px; color: #94a3b8; font-weight: 500;">Fill in the details to start a new loan</p>
                    </div>
                </div>
                <button type="button" class="close btn-close text-white" data-bs-dismiss="modal" aria-label="Close" style="background: rgba(255,255,255,0.1); border: none; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; opacity: 0.9; transition: all 0.2s;">
                    <span aria-hidden="true" style="color: #fff; font-size: 20px;">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background: #f1f5f9; padding: 28px 32px; max-height: 75vh; overflow-y: auto;">
                <form action="{{ route('client.loan.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <!-- Column 1: Client & Loan Details -->
                        <div class="col-md-6">
                            <div class="loan-form-section">
                                <div class="loan-form-section-title">
                                    <i class="fas fa-user-circle"></i> Client & Loan Details
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_client_id" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-user"></i></span>
                                        Select Client
                                    </label>
                                    <select class="glm-input" id="global_client_id" name="client_id" required>
                                        <option value="" disabled selected>— Search for a client —</option>
                                        @foreach($clients as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }} {{ $c->lname }} (Phone: {{ $c->phone }})</option>
                                        @endforeach
                                    </select>
                                    <div class="mt-2 text-right">
                                        <small><a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#addClientModal" style="color: #4338ca; font-weight: 700; text-decoration: none;"><i class="fas fa-user-plus"></i> Client not found? Add New</a></small>
                                    </div>
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_principal_amount" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-coins"></i></span>
                                        Principal Amount (Ksh)
                                    </label>
                                    <input type="number" class="glm-input" id="global_principal_amount" name="amount" placeholder="e.g. 50,000" required>
                                    <div class="glm-input-hint">Enter the total loan amount requested</div>
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_interest_rate" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-percentage"></i></span>
                                        Interest Rate (%)
                                    </label>
                                    <input type="number" step="0.01" class="glm-input" id="global_interest_rate" name="interest_rate" placeholder="e.g. 12" required>
                                </div>

                                <div class="glm-form-group" style="margin-bottom:0;">
                                    <label for="global_loan_term" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-clock"></i></span>
                                        Loan Term (Months)
                                    </label>
                                    <input type="number" class="glm-input" id="global_loan_term" name="period" placeholder="e.g. 12" required>
                                </div>
                            </div>
                        </div>

                        <!-- Column 2: Schedule & Options -->
                        <div class="col-md-6">
                            <div class="loan-form-section">
                                <div class="loan-form-section-title">
                                    <i class="fas fa-calendar-alt"></i> Schedule & Options
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_start_date" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-calendar-day"></i></span>
                                        Start Date
                                    </label>
                                    <input type="date" class="glm-input" id="global_start_date" name="start_date" required>
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_end_date" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-calendar-check"></i></span>
                                        End Date
                                    </label>
                                    <input type="date" class="glm-input" id="global_end_date" name="end_date" required>
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_loan_type" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-layer-group"></i></span>
                                        Loan Type
                                    </label>
                                    <select class="glm-input" id="global_loan_type" name="loan_type" onchange="toggleGlobalFeeInput()">
                                        <option value="standard">Standard (LAF)</option>
                                        <option value="manual_fee">Manual Fee (No LAF)</option>
                                    </select>
                                </div>

                                <div class="glm-form-group" id="global_fee_input_group" style="display: none;">
                                    <label for="global_application_fee_percentage" class="glm-label warning-label">
                                        <span class="label-icon"><i class="fas fa-exclamation-triangle"></i></span>
                                        Application Fee (%) <span style="color:#d97706; font-size:12px; font-weight:600;">[2–5%]</span>
                                    </label>
                                    <input type="number" step="0.01" min="2" max="5" class="glm-input warning-input" id="global_application_fee_percentage" name="application_fee_percentage" placeholder="e.g. 3.5">
                                </div>

                                <div class="glm-form-group">
                                    <label for="global_attachments" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-paperclip"></i></span>
                                        Attachments
                                    </label>
                                    <input type="file" class="glm-file-upload" id="global_attachments" name="attachments[]" multiple>
                                    <div class="glm-input-hint">Upload supporting documents (PDF, images)</div>
                                </div>

                                <div class="glm-form-group" style="margin-bottom:0;">
                                    <label for="global_additional_notes" class="glm-label">
                                        <span class="label-icon"><i class="fas fa-sticky-note"></i></span>
                                        Additional Notes
                                    </label>
                                    <textarea class="glm-input" id="global_additional_notes" name="additional_notes" rows="3" placeholder="Any special conditions or notes..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="glm-submit-btn">
                        <i class="fas fa-paper-plane"></i> Submit Loan Application
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleGlobalFeeInput() {
        var type = document.getElementById('global_loan_type').value;
        if (type === 'manual_fee') {
            document.getElementById('global_fee_input_group').style.display = 'block';
            document.getElementById('global_application_fee_percentage').setAttribute('required', 'required');
        } else {
            document.getElementById('global_fee_input_group').style.display = 'none';
            document.getElementById('global_application_fee_percentage').removeAttribute('required');
        }
    }
</script>
