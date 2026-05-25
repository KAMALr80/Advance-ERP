<div class="modal-dialog modal-lg" role="document">
  <div class="modal-content" style="border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
    <div class="modal-header" style="background: #222d32; color: #fff; border-top-left-radius: 6px; border-top-right-radius: 6px;">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.8;"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="gridSystemModalLabel">
        <i class="fa fa-link"></i> Generate Combined Payment Link (US Market)
      </h4>
    </div>

    <div class="modal-body" style="padding: 25px;">
      <div class="row">
        <!-- Left Column: Settings and Selected Invoices -->
        <div class="col-md-6">
          <h4 style="margin-top: 0; padding-bottom: 8px; border-bottom: 2px solid #3c8dbc; color: #3c8dbc; font-weight: bold;">
            <i class="fa fa-shopping-cart"></i> Selected Invoices
          </h4>
          <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px; margin-bottom: 15px; background: #fafafa;">
            <table class="table table-condensed table-striped" style="margin-bottom: 0;">
              <thead>
                <tr>
                  <th>Invoice No.</th>
                  <th class="text-right">Due Amount</th>
                </tr>
              </thead>
              <tbody id="selected-invoices-list">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>

          <div style="padding: 10px; background: #e7f3fc; border-radius: 4px; margin-bottom: 20px;">
            <div style="font-size: 15px; color: #31708f; display: flex; justify-content: space-between;">
              <span><strong>Grand Total Due:</strong></span>
              <span><strong id="combined-grand-total">$0.00</strong></span>
            </div>
          </div>

          <h4 style="padding-bottom: 8px; border-bottom: 2px solid #00a65a; color: #00a65a; font-weight: bold;">
            <i class="fa fa-cog"></i> Payment Configuration
          </h4>
          
          <div class="form-group">
            <label for="modal-cashapp-tag"><i class="fa fa-dollar"></i> Cash App Tag (Payee ID)</label>
            <input type="text" id="modal-cashapp-tag" class="form-control" placeholder="e.g. $WarehouseSupply" style="border-radius: 4px;">
            <p class="help-block" style="font-size: 11px;">Starts with $</p>
          </div>

          <div class="form-group">
            <label for="modal-venmo-user"><i class="fa fa-mobile-phone"></i> Venmo Username</label>
            <input type="text" id="modal-venmo-user" class="form-control" placeholder="e.g. WarehouseSupply" style="border-radius: 4px;">
            <p class="help-block" style="font-size: 11px;">Without @</p>
          </div>

          <div class="form-group">
            <label for="modal-link-expiry"><i class="fa fa-clock-o"></i> Link Expiry Period</label>
            <select id="modal-link-expiry" class="form-control" style="border-radius: 4px;">
              <option value="1">1 Day</option>
              <option value="3">3 Days</option>
              <option value="7" selected>7 Days</option>
              <option value="15">15 Days</option>
              <option value="30">30 Days</option>
            </select>
          </div>
        </div>

        <!-- Right Column: Live Summary Message Preview -->
        <div class="col-md-6">
          <h4 style="margin-top: 0; padding-bottom: 8px; border-bottom: 2px solid #f39c12; color: #f39c12; font-weight: bold;">
            <i class="fa fa-eye"></i> Live Message Preview
          </h4>
          
          <div class="form-group" style="margin-bottom: 10px;">
            <textarea id="live-message-preview" class="form-control" rows="15" readonly 
              style="font-family: monospace; font-size: 12px; background: #fdfdfd; border-radius: 4px; resize: none; border-color: #f39c12; cursor: text; padding: 12px;"></textarea>
          </div>

          <div class="form-group" style="margin-bottom: 12px;">
            <label style="color: #333; font-weight: bold; font-size: 13px;"><i class="fa fa-link text-primary"></i> Direct Payment URL Only</label>
            <div class="input-group">
              <input type="text" id="modal-direct-checkout-url" class="form-control" readonly style="font-family: monospace; font-size: 12px; background: #fff; font-weight: bold;" placeholder="Generating Link...">
              <span class="input-group-btn">
                <button type="button" class="btn btn-primary" id="btn-copy-only-url" title="Copy URL Only" style="font-weight: bold;">
                  <i class="fa fa-clipboard"></i> Copy URL
                </button>
              </span>
            </div>
          </div>

          <div class="form-group" style="margin-bottom: 15px;">
            <label style="color: #22c55e; font-weight: bold; font-size: 13px;"><i class="fa fa-money text-success"></i> Direct Zelle URL Only</label>
            <div class="input-group">
              <input type="text" id="modal-zelle-checkout-url" class="form-control" readonly style="font-family: monospace; font-size: 12px; background: #fff; font-weight: bold;" placeholder="Generating Link...">
              <span class="input-group-btn">
                <button type="button" class="btn btn-success" id="btn-copy-zelle-url" title="Copy Zelle URL Only" style="font-weight: bold;">
                  <i class="fa fa-clipboard"></i> Copy Zelle URL
                </button>
              </span>
            </div>
          </div>

          <div class="alert alert-warning" id="copy-success-alert" style="display: none; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
            <i class="fa fa-check"></i> Copied to Clipboard successfully!
          </div>

          <button type="button" class="btn btn-block btn-success btn-lg" id="btn-copy-payment-summary" style="font-weight: bold; border-radius: 4px;">
            <i class="fa fa-copy"></i> Copy Payment Summary & Links
          </button>
        </div>
      </div>
    </div>

    <div class="modal-footer" style="background: #f4f4f4; border-bottom-left-radius: 6px; border-bottom-right-radius: 6px;">
      <button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius: 4px;">Close</button>
    </div>
  </div>
</div>
