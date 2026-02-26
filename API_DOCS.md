# DevOps Hub API Documentation

The DevOps Hub provides a fully-featured REST API to manage servers, deployments, logs, and alerts.
Base URL: `http://your-domain.com/api`

## Authentication

The API uses **JWT (JSON Web Tokens)** for authentication.
All protected routes require an `Authorization` header:
`Authorization: Bearer <your_jwt_token>`

### 1. Login
- **Endpoint**: `POST /auth/login`
- **Body**:
  ```json
  {
      "email": "admin@example.com",
      "password": "password"
  }
  ```
- **Response**: Returns `{ "access_token": "...", "token_type": "bearer", ...}`

### 2. Get Current User
- **Endpoint**: `POST /auth/me`
- **Requires**: Bearer Token
- **Response**: User object with roles & permissions

---

## Server Management

### 1. List Servers
- **Endpoint**: `GET /servers`
- **Requires**: Bearer Token
- **Query Params**: `search`, `status`
- **Response**: Paginated list of servers.

### 2. Get Server Details
- **Endpoint**: `GET /servers/{id}`
- **Requires**: Bearer Token

### 3. Create Server
- **Endpoint**: `POST /servers`
- **Requires**: Bearer Token (Admin/DevOps role)
- **Body**: `name`, `hostname`, `ip_address`, `os`, `cpu_cores`, `ram_gb`, `disk_gb`

### 4. Fetch Server Metrics
- **Endpoint**: `GET /servers/{id}/metrics`
- **Requires**: Bearer Token
- **Query Params**: `range` (e.g., "1h", "24h", "7d")
- **Response**: Time-series array of CPU, Memory, Disk usage metrics.

---

## Deployments

### 1. List Deployments
- **Endpoint**: `GET /deployments`
- **Requires**: Bearer Token
- **Query Params**: `status`
- **Response**: Paginated list of deployments.

### 2. Trigger Deployment
- **Endpoint**: `POST /deployments`
- **Requires**: Bearer Token (Admin/DevOps/Developer role)
- **Body**: `server_id`, `project_name`, `branch` (optional), `commit_hash` (optional)
- **Response**: The newly created deployment object with auto-generated pipeline steps.

### 3. Get Deployment Status
- **Endpoint**: `GET /deployments/{id}`
- **Requires**: Bearer Token
- **Response**: Deployment details including pipeline steps and logs.

---

## Systems Logs

### 1. List Logs
- **Endpoint**: `GET /logs`
- **Requires**: Bearer Token
- **Query Params**: `server_id`, `level`, `search`, `source`
- **Response**: Paginated standard application/system logs.

---

## Alerts

### 1. List Active Alerts
- **Endpoint**: `GET /alerts`
- **Requires**: Bearer Token
- **Query Params**: `status` (active/acknowledged/resolved), `severity`

### 2. Create Alert
- **Endpoint**: `POST /alerts`
- **Requires**: Bearer Token
- **Body**: `title`, `message`, `severity` (info/warning/error/critical), `server_id` (optional)

### 3. Acknowledge Alert
- **Endpoint**: `PUT /alerts/{id}/acknowledge`
- **Requires**: Bearer Token

### 4. Resolve Alert
- **Endpoint**: `PUT /alerts/{id}/resolve`
- **Requires**: Bearer Token

---

## Notes
- To test the API natively, you can use Postman. Set the `Authorization` header to `Bearer YOUR_TOKEN` after hitting the `/api/auth/login` endpoint.
- Most routes are protected by Spatie Role/Permission checks mapped to specific features.
