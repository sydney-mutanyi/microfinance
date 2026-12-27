@extends('users.users.layout')

@section('content')
    <style>
        .container {
            width: 100%;
        }




        .card {
            /* border-radius: 10px; */
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
        }

        .header {
            background-color: #06497E ;
            color: #ffffff;
            padding: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 5px 5px 0 0;
        }

        .header h2 {
            margin: 0;
        }

        .icon-button {
            background-color: #ffffff;
            color: #060400;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .icon-button:hover {
            background-color: #004080;
        }

        .table-header {
            background-color: #343a40;
            color: #ffffff;
            padding: 15px;
            position: relative;
            border: 1px solid #dee2e6;
        }

        .border-line {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 50%;
            border-left: 2px solid #ffffff;
            height: 100%;
            content: '';
        }

        .table-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px;
            position: relative;
            border: 1px solid #dee2e6;
            transition: background-color 0.3s;
        }

        .table-row:hover {
            background-color: #f0f0f0;
        }

        .first-row {
            background-color: #06497E ;
            color: #ffffff;
        }

        .edit-icon {
            color: #ffffff;
            font-size: 18px;
            margin-right: 10px;
            cursor: pointer;
        }

        .use-column,
        .name-column,
        .age-column {
            flex: 2;
            text-align: center;
            padding: 10px;
            border-right: 1px solid #dee2e6;
        }

        .age-column {
            flex: 1;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
            text-align: center;
            padding: 20px;
        }

        .close-button {
            background-color: #06497E ;
            color: #ffffff;
            border: none;
            padding: 8px 15px;
            padding-bottom: 5px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
            transition: background-color 0.3s;
        }

        .close-button:hover {
            background-color: #c82333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
        }

        input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .create-button,
        .list-button {
            background-color: #0056b3;
            color: #ffffff;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .create-button:hover,
        .list-button:hover {
            background-color: #004080;
        }
    </style>
    <!-- partial -->
    <div class="main-panel">
        <div class="content-wrapper">
            <div class="row">

                <div class="col-md-12 grid-margin">
                    <div class="card">
                        <div class="row">
                            <div class="col-md-4 d-flex align-items-center">
                                <div class="d-flex flex-row align-items-center">
                                    <i class="mdi mdi-compass-outline icon-lg text-warning"></i>
                                    <p class="mb-0 ml-1">
                                        Name: {{ Auth::user()->name }}

                                    </p>
                                </div>
                            </div>
                            <div class="col-md-4 d-flex align-items-center">
                                <div class="d-flex flex-row align-items-center">
                                    <i class="mdi mdi-compass-outline icon-md text-success"></i>
                                    <p class="mb-0 ml-1">
                                        {{-- Domain ID: DV/ {{ $domain->id }} --}}
                                </div>
                            </div>
                            <div class="col-md-4 d-flex align-items-center">
                                <div class="d-flex flex-row align-items-center">
                                    <i class="mdi mdi-compass-outline icon-sm text-danger"></i>
                                    <p class="mb-0 ml-1">
                                        {{-- Creation Date: {{ $domain->created_at->format('Y-m-d') }} --}}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 grid-margin">
                    <div class="card">

                        <!-- Display any success messages -->
                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <!-- Display validation errors -->
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif


                        <div class="card-body">

                            <h4 class="card-title">Registrant Information</h4>

                            <ul class="list-ticked" style="font-size:18px; letter-spacing:0.6px">
                                <li>Service No : </li>
                                <li>Registration Date : </li>

                                <li>domain Title : </li>
                                <li>Title : </li>




                            </ul>


                        </div>



                    </div>
                </div>

                <div class="col-md-6 grid-margin">
                    <div class="card">


                        <div class="card-body">

                            <h4 class="card-title">Application Details</h4>

                            <ul class="list-ticked" style="font-size:18px; letter-spacing:0.6px">
                                <li>Location : </li>


                                <li>Contact :  </li>
                                <li>Phone :  </li>


                                <li>Status : </li>

                            </ul>

                            <br>


                        </div>



                    </div>
                </div>



                <div class="col-md-12 grid-margin">
                    <div class="card">



                        <div class="card-body">

                            <h4 class="card-title">About Us</h4>

                            <div class="media-body">
                                <p></p>
                            </div>
                        </div>


                    </div>


                </div>

                <div class="col-md-12 grid-margin">
                    <div class="card">

                        <div class="card-body">

                            <h4 class="card-title">Description 1</h4>

                            <div class="media-body">
                                <p></p>
                            </div>
                        </div>


                    </div>


                </div>


                <div class="col-md-12 grid-margin">
                    <div class="card">

                        <div class="card-body">

                            <h4 class="card-title">Description 2</h4>

                            <div class="media-body">
                                <p></p>
                            </div>
                        </div>


                    </div>


                </div>




                <div class="col-md-12 grid-margin ">
                    <div class="container">
                        <div class="header">
                            <h2>Attachments</h2>
                            <div>
                                <button class="create-button" onclick="openModal('addUpload')">Upload
                                    <span>&#x1F195;</span></button>

                            </div>
                        </div>

                        <div class="table-row first-row">
                            <div class="edit-icon" onclick="openModal('tableModal')">View</div>
                            <div class="use-column">Upload Date</div>
                            <div class="name-column">Category</div>
                           


                        </div>

                    
                            {{-- <div class="table-row">

                                <div class="edit-icon">
                                    <a href="{{ asset('storage/' . $x->file_path) }}" target="_blank">
                                        ✎ </a>
                                </div>

                                <div class="name-column">{{ $x->created_at->format('Y-m-d') }}</div>

                                <div class="use-column">{{ $x->name }}</div>

                               



                            </div> --}}
              

                    </div>
                 
                </div>

                <div class="col-md-12 grid-margin">

                    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
                    <meta name="csrf-token" content="{{ csrf_token() }}">

                    <style>
                        body {
                            background-color: #F8F9FA;
                        }
                        .card-header {
                            background-color: #06497E;
                            color: white;
                        }
                        .btn-primary, .btn-danger {
                            background-color: #060400;
                            border-color: #060400;
                        }
                        .btn-primary:hover, .btn-danger:hover {
                            background-color: #06497E;
                            border-color: #06497E;
                        }
                        .form-control {
                            margin-bottom: 15px;
                        }
                        .table th, .table td {
                            vertical-align: middle;
                        }
                    </style>
              
               
                
                <div class="container mt-5">
                    <div class="card">
                        <div class="card-header">
                            <h3>Manage Services</h3>
                            <button class="btn btn-primary" data-toggle="modal" data-target="#createModal">
                                <i class="fas fa-plus"></i> Add Service
                            </button>
                        </div>
                        <div class="card-body">
                            @if(session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif
                            <table class="table table-striped table-bordered" id="services-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Image</th>
                                        <th>Description</th>
                                        <th>Price</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                {{-- <tbody>
                                    @foreach($services as $service)
                                    <tr>
                                        <td>{{ $service->name }}</td>
                                        <td>{{ $service->category }}</td>
                                        <td><img src="{{ asset('storage/' . $service->image) }}" alt="{{ $service->name }}" width="50"></td>
                                        <td>{{ $service->description }}</td>
                                        <td>{{ $service->price }}</td>
                                        <td>
                                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#editModal" data-id="{{ $service->id }}" data-name="{{ $service->name }}" data-category="{{ $service->category }}" data-price="{{ $service->price }}" data-description="{{ $service->description }}" data-image="{{ asset('storage/' . $service->image) }}">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form action="{{ route('services.destroy', $service) }}" method="POST" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody> --}}
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Create Service Modal -->
                <div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <form action="" method="POST" enctype="multipart/form-data">
                                @csrf

                                
                                <div class="modal-header">
                                    <h5 class="modal-title" id="createModalLabel">Create Service</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">

                                  

                                    <div class="form-group">
                                        <label for="name">Name</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>

                             

                                        <input type="hidden" name="domain_id" class="form-control" value=" ">
                              

                                    <div class="form-group">
                                        <label for="category">Category</label>
                                        <input type="text" class="form-control" id="category" name="category" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="image">Image</label>
                                        <input type="file" class="form-control" id="image" name="image">
                                    </div>
                                    <div class="form-group">
                                        <label for="price">Price</label>
                                        <input type="number" class="form-control" id="price" name="price" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="description">Description</label>
                                        <textarea class="form-control" id="description" name="description" required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                                
                <div class="container mt-5">
                    <div class="card">
                        <div class="card-header">
                            <h3>Social Links</h3>
                            <button class="btn btn-primary" data-toggle="modal" data-target="#socialModal">
                                <i class="fas fa-plus"></i> Add Link
                            </button>
                        </div>
                        <div class="card-body">
                            @if(session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif
                            <table class="table table-striped table-bordered" id="services-table">
                                <thead>
                                    <tr>
                                        <th>Social</th>
                                        <th>Link</th>
                                        <th>#</th>

                                 
                                    </tr>
                                </thead>
                                <tbody>
                             
                                    {{-- <tr>
                                        <td>{{ $x->platform }}</td>
                                        <td>{{ $x->link }}</td>
                              
                                        <td>
                           
                                            <form action="" method="POST" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Create Service Modal -->
                <div class="modal fade" id="socialModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <form action="" method="POST" enctype="multipart/form-data">
                                @csrf

                                
                                <div class="modal-header">
                                    <h5 class="modal-title" id="createModalLabel">Add Acount</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">

                                  

                          

                             

                                        <input type="hidden" name="domain_id" class="form-control" value=" ">

                                        <div class="form-group form-control">
                                            <label for="category">Platform</label>

                                            <select name="platform" id="platform">
                                                <option value="Facebook" name="Facebook">Facebook</option>
                                                <option value="Twitter" name="Twitter">Twitter</option>
                                                <option value="Linkedin" name="Linkedin">Linkedin</option>
                                                <option value="Instagram" name="Instagram">Instagram</option>
                                            </select>
                                            
                                        </div>
                              

                                        <div class="form-group">
                                            <label for="name">Link</label>
                                            <input type="text" class="form-control" id="name" name="link" required>
                                        </div>
                               
                     
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Service Modal (continued) -->
                {{-- <div class="modal-body">
                    <input type="hidden" id="edit-id" name="id">
                    <div class="form-group">
                        <label for="edit-name">Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-category">Category</label>
                        <input type="text" class="form-control" id="edit-category" name="category" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-image">Image</label>
                        <input type="file" class="form-control" id="edit-image" name="image">
                    </div>
                    <div class="form-group">
                        <label for="edit-price">Price</label>
                        <input type="number" class="form-control" id="edit-price" name="price" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-description">Description</label>
                        <textarea class="form-control" id="edit-description" name="description" required></textarea>
                    </div>
                </div> --}}
                {{-- <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div> --}}
                </form>
                </div>
                </div>
                </div>

   
                
                
                </div>





            </div>

        </div>
    </div>



    <div class="modal" id="addUpload">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('addUpload')">X</span>

            <form action="" method="POST" enctype="multipart/form-data">
                @csrf

                <input type="hidden" value="" name="domain_id">

           

                <div class="form-group">
                    <label for="field_type">Image Type:</label>
                    <select id="field_type" name="name" class="form-control">
                        <option value="carousel">Carousel</option>
                        <option value="marketing">Marketing</option>
                        <option value="banner_img">Banner Image</option>
                        <option value="gallery_img">Gallery Image</option>

                        <option value="about">About</option>
                        <option value="pdf">Pdf</option>

                    </select>
                </div>

              

                <div class="form-group">
                    <label for="file">Choose File</label>
                    <input type="file" id="file" name="file" class="form-control" required>
                </div>



                <button type="submit" class="btn btn-primary">Upload</button>
            </form>



        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
    </script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        fetchServices();
    });

    function fetchServices() {
        fetch('/services')
            .then(response => response.json())
            .then(services => {
                const tbody = document.querySelector('#services-table tbody');
                tbody.innerHTML = ''; // Clear the existing rows
                services.forEach(service => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${service.name}</td>
                        <td>${service.category}</td>
                        <td><img src="${service.image}" alt="${service.name}" width="50"></td>
                        <td>${service.description}</td>
                        <td>${service.price}</td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="editService(${service.id})">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteService(${service.id})">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            })
            .catch(error => console.error('Error fetching services:', error));
    }

    function createService() {
        const formData = new FormData();
        formData.append('name', document.getElementById('name').value);
        formData.append('category', document.getElementById('category').value);
        formData.append('description', document.getElementById('description').value);
        formData.append('price', document.getElementById('price').value);

        const imageFile = document.getElementById('image').files[0];
        if (imageFile) {
            formData.append('image', imageFile);
        }

        fetch('/services', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.errors) {
                console.error('Validation errors:', data.errors);
                // Display errors to the user
            } else {
                fetchServices();
                resetForm();
                console.log('Service created:', data);
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function editService(id) {
        fetch(`/services/${id}`)
            .then(response => response.json())
            .then(service => {
                document.getElementById('name').value = service.name;
                document.getElementById('category').value = service.category;
                document.getElementById('description').value = service.description;
                document.getElementById('price').value = service.price;
                document.getElementById('service-id').value = service.id;

                // Reset file input
                document.getElementById('image').value = '';

                document.getElementById('submit-button').innerText = 'Update Service';
                document.getElementById('submit-button').onclick = function() {
                    updateService(service.id);
                };
            })
            .catch(error => console.error('Error fetching service:', error));
    }

    function updateService(id) {
        const formData = new FormData();
        formData.append('_method', 'PUT'); // Laravel will use this to determine the method
        formData.append('name', document.getElementById('name').value);
        formData.append('category', document.getElementById('category').value);
        formData.append('description', document.getElementById('description').value);
        formData.append('price', document.getElementById('price').value);

        const imageFile = document.getElementById('image').files[0];
        if (imageFile) {
            formData.append('image', imageFile);
        }

        fetch(`/services/${id}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.errors) {
                console.error('Validation errors:', data.errors);
                // Display errors to the user
            } else {
                fetchServices();
                resetForm();
                console.log('Service updated:', data);
            }
        })
        .catch(error => console.error('Error updating service:', error));
    }

    function deleteService(id) {
        if (confirm('Are you sure you want to delete this service?')) {
            fetch(`/services/${id}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    fetchServices(); // Refresh the services list
                    console.log('Service deleted:', data.message);
                } else {
                    console.error('Error deleting service:', data);
                }
            })
            .catch(error => console.error('Error deleting service:', error));
        }
    }

    function resetForm() {
        document.getElementById('service-id').value = '';
        document.getElementById('name').value = '';
        document.getElementById('category').value = '';
        document.getElementById('description').value = '';
        document.getElementById('price').value = '';
        document.getElementById('image').value = ''; // Clear file input
        document.getElementById('submit-button').innerText = 'Create Service';
        document.getElementById('submit-button').onclick = createService;
    }
</script>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>



<script>
    $('#editModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var id = button.data('id');
        var name = button.data('name');
        var category = button.data('category');
        var price = button.data('price');
        var description = button.data('description');
        var image = button.data('image');
        
        var modal = $(this);
        modal.find('#edit-id').val(id);
        modal.find('#edit-name').val(name);
        modal.find('#edit-category').val(category);
        modal.find('#edit-price').val(price);
        modal.find('#edit-description').val(description);
        modal.find('#edit-image').attr('data-image', image);
    });
</script>


@endsection
