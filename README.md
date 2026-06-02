# Magento 2 MCP Server

MCP (Model Context Protocol) server for Magento 2. Exposes store data and operations through a JSON-RPC API following the MCP specification.

## Requirements

- Magento 2.4+
- PHP 8.1+

## Installation

```bash
bin/magento module:enable Mcp_Core
bin/magento setup:upgrade
bin/magento cache:clean
```

## Usage

The MCP server responds to **POST** requests at:

```
https://yourstore.com/mcp/server
```

### Authentication

Include an admin integration token in the `Authorization` header:

```
Authorization: Bearer <admin-oauth-token>
```

Generate a token from **System > Extensions > Integrations** in the Magento Admin.

### JSON-RPC Methods

#### `initialize`

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "initialize",
  "params": {}
}
```

#### `tools/list`

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/list",
  "params": {}
}
```

#### `tools/call`

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "get_orders",
    "arguments": {}
  }
}
```

### Available Tools

| Tool                      | Description                 |
| ------------------------- | --------------------------- |
| `get_orders`              | List sales orders           |
| `get_order_items`         | List order items            |
| `get_quotes`              | List shopping carts         |
| `get_quote_items`         | List cart items             |
| `get_creditmemos`         | List credit memos           |
| `get_products`            | List catalog products       |
| `get_categories`          | List categories             |
| `get_product_prices`      | List product prices         |
| `get_product_tier_prices` | List product tier prices    |
| `get_tax_rules`           | List tax rules              |
| `get_stock_single_stock`  | Get stock for a single item |
| `get_customers`           | List customers              |
| `get_cart_price_rules`    | List cart price rules       |
| `get_coupons`             | List coupons                |
| `get_admins`              | List admin users            |
| `get_locked_admins`       | List locked admin users     |
| `get_system_versions`     | List system module versions |
| `get_logs`                | List and read log files     |
| `get_stores`              | List store views            |

## MCP Client Configuration

Configure this server in your preferred MCP client:

| Client              | Config file                  |
| ------------------- | ---------------------------- |
| **VS Code (local)** | `.vscode/mcp.json`           |
| **Claude Desktop**  | `claude_desktop_config.json` |
| **Cursor**          | `.cursor/mcp.json`           |

Example `.vscode/mcp.json`:

```json
{
  "servers": {
    "Magento MCP": {
      "url": "https://yourstore.com/mcp/server",
      "type": "http",
      "headers": {
        "Authorization": "Bearer ${input:magentoAdminToken}",
        "Content-Type": "application/json"
      }
    }
  },
  "inputs": [
    {
      "id": "magentoAdminToken",
      "type": "promptString",
      "description": "Magento Admin Integration Token",
      "password": true
    }
  ]
}
```

## Postman Example

**Request:**

```
POST https://yourstore.com/mcp/server
Authorization: Bearer xxxxxxxxxxxxxxxxxxxxxx
Content-Type: application/json
```

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/list",
  "params": {}
}
```

**Response:**

```json
{
    "jsonrpc": "2.0",
    "id": 1,
    "result": {
        "tools": [
            {
                "name": "get_orders",
                "description": "List sales orders",
                "inputSchema": { ... }
            }
        ]
    }
}
```
