  <!-- Modal -->

  
  <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">

 

    <div class="container">
        <header class="header">
            <div class="header-left">
                <h1>LGD Transactions</h1>
            </div>
            <div class="header-right">
                <button class="icon-btn" id="refreshBtn"><i class="fas fa-sync-alt"></i></button>
                <button class="icon-btn" id="deleteBtn"><i class="fas fa-trash"></i></button>
                <button class="icon-btn" id="addBtn"><i class="fas fa-plus"></i></button>
                <button type="button" class="btn-close icon-btn " data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
        </header>
    </div>


         

          
        </div>
        <div class="modal-body">
            <h5 class="modal-title" id="staticBackdropLabel">Modal title</h5>

            <input type="text" class="form-control" id="clientNo" name="clientNo" value="{{ $clientNo ?? '' }}">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary">Understood</button>
        </div>
      </div>
    </div>
  </div>