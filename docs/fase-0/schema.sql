-- Skema V1 (draf Fase 0). Sumber untuk migrasi Laravel di Fase 1-2.
-- FK memakai (business_id, id) supaya baris tidak bisa menunjuk data usaha lain.
-- Tabel bawaan Laravel/Sanctum (jobs, personal_access_tokens, dll.) tidak ditulis di sini.

CREATE TABLE businesses (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(150) NOT NULL,
  business_timezone VARCHAR(64) NOT NULL,
  currency_code VARCHAR(3) NOT NULL DEFAULT 'IDR',
  owner_google_sub VARCHAR(64) NOT NULL,
  config_version INT NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_businesses_0 (owner_google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE permissions (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  permission_key VARCHAR(80) NOT NULL,
  description VARCHAR(190) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_permissions_0 (permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE roles (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(60) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_tenant (business_id, id),
  CONSTRAINT fk_roles_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_roles_0 (business_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE role_permissions (
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  role_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  permission_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (role_id,permission_id),
  CONSTRAINT fk_role_permissions_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_role_permissions_0 FOREIGN KEY (business_id, role_id) REFERENCES roles (business_id, id),
  CONSTRAINT fk_role_permissions_perm FOREIGN KEY (permission_id) REFERENCES permissions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_profiles (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(100) NOT NULL,
  employee_code VARCHAR(30) NOT NULL,
  role_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  pin_hash VARCHAR(255) NULL,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME(3) NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  last_login_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_employee_profiles_tenant (business_id, id),
  CONSTRAINT fk_employee_profiles_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_employee_profiles_0 (business_id,employee_code),
  CONSTRAINT fk_employee_profiles_0 FOREIGN KEY (business_id, role_id) REFERENCES roles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings_credentials (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  pin_hash VARCHAR(255) NOT NULL,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings_credentials_tenant (business_id, id),
  CONSTRAINT fk_settings_credentials_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_settings_credentials_0 (business_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE authorized_devices (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_code VARCHAR(8) NOT NULL,
  device_name VARCHAR(100) NOT NULL,
  device_fingerprint VARCHAR(190) NOT NULL,
  is_authorized BOOLEAN NOT NULL DEFAULT 1,
  revoked_at DATETIME(3) NULL,
  last_seen_at DATETIME(3) NULL,
  last_sync_at DATETIME(3) NULL,
  config_version INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_authorized_devices_tenant (business_id, id),
  CONSTRAINT fk_authorized_devices_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_authorized_devices_0 (business_id,device_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_logs (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  actor_type VARCHAR(20) NOT NULL,
  actor_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  before_json JSON NULL,
  after_json JSON NULL,
  reason VARCHAR(255) NULL,
  device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_audit_logs_tenant (business_id, id),
  CONSTRAINT fk_audit_logs_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  KEY ix_audit_logs_0 (business_id,created_at),
  KEY ix_audit_logs_1 (business_id,entity_type,entity_id),
  CONSTRAINT fk_audit_logs_0 FOREIGN KEY (business_id, device_id) REFERENCES authorized_devices (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE config_versions (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  version INT NOT NULL,
  effective_at DATETIME(3) NOT NULL,
  changed_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  summary VARCHAR(255) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_config_versions_tenant (business_id, id),
  CONSTRAINT fk_config_versions_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_config_versions_0 (business_id,version),
  CONSTRAINT fk_config_versions_0 FOREIGN KEY (business_id, changed_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tax_profiles (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(100) NOT NULL,
  tax_type VARCHAR(30) NOT NULL,
  rate DECIMAL(9,6) NOT NULL,
  calculation_mode VARCHAR(20) NOT NULL,
  taxable_base_rule VARCHAR(40) NOT NULL,
  rounding_mode VARCHAR(20) NOT NULL,
  rounding_unit INT NOT NULL DEFAULT 1,
  effective_from DATETIME(3) NOT NULL,
  effective_to DATETIME(3) NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tax_profiles_tenant (business_id, id),
  CONSTRAINT fk_tax_profiles_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT ck_tax_profiles_0 CHECK (rate >= 0),
  CONSTRAINT ck_tax_profiles_1 CHECK (rounding_unit > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_charge_settings (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  is_enabled BOOLEAN NOT NULL DEFAULT 0,
  rate DECIMAL(9,6) NOT NULL DEFAULT 0,
  is_taxable BOOLEAN NOT NULL DEFAULT 0,
  effective_from DATETIME(3) NOT NULL,
  effective_to DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_service_charge_settings_tenant (business_id, id),
  CONSTRAINT fk_service_charge_settings_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT ck_service_charge_settings_0 CHECK (rate >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(100) NOT NULL,
  item_type VARCHAR(10) NOT NULL,
  tax_profile_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_tenant (business_id, id),
  CONSTRAINT fk_categories_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_categories_0 FOREIGN KEY (business_id, tax_profile_id) REFERENCES tax_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE items (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  category_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  item_type VARCHAR(10) NOT NULL,
  sku VARCHAR(60) NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  base_price BIGINT NOT NULL,
  tax_profile_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_items_tenant (business_id, id),
  CONSTRAINT fk_items_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_items_0 (business_id,sku),
  CONSTRAINT fk_items_0 FOREIGN KEY (business_id, category_id) REFERENCES categories (business_id, id),
  CONSTRAINT fk_items_1 FOREIGN KEY (business_id, tax_profile_id) REFERENCES tax_profiles (business_id, id),
  CONSTRAINT ck_items_0 CHECK (item_type IN ('fnb','service')),
  CONSTRAINT ck_items_1 CHECK (base_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE modifier_groups (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(100) NOT NULL,
  selection_type VARCHAR(10) NOT NULL,
  min_select INT NOT NULL DEFAULT 0,
  max_select INT NOT NULL DEFAULT 1,
  is_required BOOLEAN NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_modifier_groups_tenant (business_id, id),
  CONSTRAINT fk_modifier_groups_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT ck_modifier_groups_0 CHECK (min_select >= 0),
  CONSTRAINT ck_modifier_groups_1 CHECK (max_select >= min_select)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE modifier_options (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  modifier_group_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(100) NOT NULL,
  price_delta BIGINT NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_modifier_options_tenant (business_id, id),
  CONSTRAINT fk_modifier_options_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_modifier_options_0 FOREIGN KEY (business_id, modifier_group_id) REFERENCES modifier_groups (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE item_modifier_groups (
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  item_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  modifier_group_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (item_id,modifier_group_id),
  CONSTRAINT fk_item_modifier_groups_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_item_modifier_groups_0 FOREIGN KEY (business_id, item_id) REFERENCES items (business_id, id),
  CONSTRAINT fk_item_modifier_groups_1 FOREIGN KEY (business_id, modifier_group_id) REFERENCES modifier_groups (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE discount_presets (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(100) NOT NULL,
  discount_type VARCHAR(10) NOT NULL,
  value DECIMAL(18,6) NOT NULL,
  requires_approval BOOLEAN NOT NULL DEFAULT 0,
  starts_at DATETIME(3) NULL,
  ends_at DATETIME(3) NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_discount_presets_tenant (business_id, id),
  CONSTRAINT fk_discount_presets_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT ck_discount_presets_0 CHECK (value >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE units (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(40) NOT NULL,
  abbreviation VARCHAR(10) NOT NULL,
  dimension VARCHAR(20) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_units_tenant (business_id, id),
  CONSTRAINT fk_units_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_units_0 (business_id,abbreviation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE unit_conversions (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  from_unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  to_unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  conversion_factor DECIMAL(18,6) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_unit_conversions_tenant (business_id, id),
  CONSTRAINT fk_unit_conversions_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_unit_conversions_0 (business_id,from_unit_id,to_unit_id),
  CONSTRAINT fk_unit_conversions_0 FOREIGN KEY (business_id, from_unit_id) REFERENCES units (business_id, id),
  CONSTRAINT fk_unit_conversions_1 FOREIGN KEY (business_id, to_unit_id) REFERENCES units (business_id, id),
  CONSTRAINT ck_unit_conversions_0 CHECK (conversion_factor > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ingredients (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(60) NULL,
  base_unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  minimum_stock DECIMAL(18,6) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ingredients_tenant (business_id, id),
  CONSTRAINT fk_ingredients_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_ingredients_0 (business_id,sku),
  CONSTRAINT fk_ingredients_0 FOREIGN KEY (business_id, base_unit_id) REFERENCES units (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ingredient_balances (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity DECIMAL(18,6) NOT NULL DEFAULT 0,
  average_cost DECIMAL(18,6) NOT NULL DEFAULT 0,
  stock_value BIGINT NOT NULL DEFAULT 0,
  needs_review BOOLEAN NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ingredient_balances_tenant (business_id, id),
  CONSTRAINT fk_ingredient_balances_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_ingredient_balances_0 (business_id,ingredient_id),
  CONSTRAINT fk_ingredient_balances_0 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE modifier_ingredient_mappings (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  modifier_option_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity_delta DECIMAL(18,6) NOT NULL,
  unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  cost_behavior VARCHAR(20) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_modifier_ingredient_mappings_tenant (business_id, id),
  CONSTRAINT fk_modifier_ingredient_mappings_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_modifier_ingredient_mappings_0 FOREIGN KEY (business_id, modifier_option_id) REFERENCES modifier_options (business_id, id),
  CONSTRAINT fk_modifier_ingredient_mappings_1 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id),
  CONSTRAINT fk_modifier_ingredient_mappings_2 FOREIGN KEY (business_id, unit_id) REFERENCES units (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recipes (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  item_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  version INT NOT NULL,
  effective_from DATETIME(3) NOT NULL,
  effective_to DATETIME(3) NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_recipes_tenant (business_id, id),
  CONSTRAINT fk_recipes_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_recipes_0 (business_id,item_id,version),
  CONSTRAINT fk_recipes_0 FOREIGN KEY (business_id, item_id) REFERENCES items (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recipe_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  recipe_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity DECIMAL(18,6) NOT NULL,
  unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  waste_factor DECIMAL(9,6) NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_recipe_lines_tenant (business_id, id),
  CONSTRAINT fk_recipe_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_recipe_lines_0 FOREIGN KEY (business_id, recipe_id) REFERENCES recipes (business_id, id),
  CONSTRAINT fk_recipe_lines_1 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id),
  CONSTRAINT fk_recipe_lines_2 FOREIGN KEY (business_id, unit_id) REFERENCES units (business_id, id),
  CONSTRAINT ck_recipe_lines_0 CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE suppliers (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(150) NOT NULL,
  contact VARCHAR(150) NULL,
  notes TEXT NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suppliers_tenant (business_id, id),
  CONSTRAINT fk_suppliers_business FOREIGN KEY (business_id) REFERENCES businesses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchases (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  supplier_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  invoice_number VARCHAR(80) NULL,
  purchase_date DATE NOT NULL,
  status VARCHAR(20) NOT NULL,
  subtotal BIGINT NOT NULL,
  discount BIGINT NOT NULL DEFAULT 0,
  additional_cost BIGINT NOT NULL DEFAULT 0,
  total BIGINT NOT NULL,
  payment_status VARCHAR(20) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchases_tenant (business_id, id),
  CONSTRAINT fk_purchases_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_purchases_0 FOREIGN KEY (business_id, supplier_id) REFERENCES suppliers (business_id, id),
  CONSTRAINT fk_purchases_1 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  purchase_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ordered_quantity DECIMAL(18,6) NOT NULL,
  received_quantity DECIMAL(18,6) NOT NULL DEFAULT 0,
  unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  unit_price DECIMAL(18,6) NOT NULL,
  line_total BIGINT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_lines_tenant (business_id, id),
  CONSTRAINT fk_purchase_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_purchase_lines_0 FOREIGN KEY (business_id, purchase_id) REFERENCES purchases (business_id, id),
  CONSTRAINT fk_purchase_lines_1 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id),
  CONSTRAINT fk_purchase_lines_2 FOREIGN KEY (business_id, unit_id) REFERENCES units (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_returns (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  purchase_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  return_date DATE NOT NULL,
  total BIGINT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_returns_tenant (business_id, id),
  CONSTRAINT fk_purchase_returns_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_purchase_returns_0 FOREIGN KEY (business_id, purchase_id) REFERENCES purchases (business_id, id),
  CONSTRAINT fk_purchase_returns_1 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_return_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  purchase_return_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  purchase_line_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity DECIMAL(18,6) NOT NULL,
  amount BIGINT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_return_lines_tenant (business_id, id),
  CONSTRAINT fk_purchase_return_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_purchase_return_lines_0 FOREIGN KEY (business_id, purchase_return_id) REFERENCES purchase_returns (business_id, id),
  CONSTRAINT fk_purchase_return_lines_1 FOREIGN KEY (business_id, purchase_line_id) REFERENCES purchase_lines (business_id, id),
  CONSTRAINT ck_purchase_return_lines_0 CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE supplier_payments (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  supplier_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  purchase_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  amount BIGINT NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  paid_at DATETIME(3) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_supplier_payments_tenant (business_id, id),
  CONSTRAINT fk_supplier_payments_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_supplier_payments_0 FOREIGN KEY (business_id, supplier_id) REFERENCES suppliers (business_id, id),
  CONSTRAINT fk_supplier_payments_1 FOREIGN KEY (business_id, purchase_id) REFERENCES purchases (business_id, id),
  CONSTRAINT fk_supplier_payments_2 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_supplier_payments_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE stock_movements (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  movement_type VARCHAR(30) NOT NULL,
  quantity_in DECIMAL(18,6) NOT NULL DEFAULT 0,
  quantity_out DECIMAL(18,6) NOT NULL DEFAULT 0,
  unit_cost DECIMAL(18,6) NOT NULL,
  source_type VARCHAR(40) NOT NULL,
  source_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  occurred_at DATETIME(3) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stock_movements_tenant (business_id, id),
  CONSTRAINT fk_stock_movements_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  KEY ix_stock_movements_0 (business_id,ingredient_id,occurred_at),
  KEY ix_stock_movements_1 (business_id,source_type,source_id),
  CONSTRAINT fk_stock_movements_0 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id),
  CONSTRAINT fk_stock_movements_1 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_stock_movements_0 CHECK (quantity_in >= 0 AND quantity_out >= 0),
  CONSTRAINT ck_stock_movements_1 CHECK ((quantity_in = 0) <> (quantity_out = 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE stock_counts (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  count_date DATE NOT NULL,
  status VARCHAR(20) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  approved_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stock_counts_tenant (business_id, id),
  CONSTRAINT fk_stock_counts_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_stock_counts_0 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT fk_stock_counts_1 FOREIGN KEY (business_id, approved_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE stock_count_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  stock_count_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  system_quantity DECIMAL(18,6) NOT NULL,
  counted_quantity DECIMAL(18,6) NOT NULL,
  variance_quantity DECIMAL(18,6) NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stock_count_lines_tenant (business_id, id),
  CONSTRAINT fk_stock_count_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_stock_count_lines_0 FOREIGN KEY (business_id, stock_count_id) REFERENCES stock_counts (business_id, id),
  CONSTRAINT fk_stock_count_lines_1 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE waste_logs (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  ingredient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity DECIMAL(18,6) NOT NULL,
  unit_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  reason_code VARCHAR(30) NOT NULL,
  cost_snapshot BIGINT NOT NULL,
  notes TEXT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  approved_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_waste_logs_tenant (business_id, id),
  CONSTRAINT fk_waste_logs_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_waste_logs_0 FOREIGN KEY (business_id, ingredient_id) REFERENCES ingredients (business_id, id),
  CONSTRAINT fk_waste_logs_1 FOREIGN KEY (business_id, unit_id) REFERENCES units (business_id, id),
  CONSTRAINT fk_waste_logs_2 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT fk_waste_logs_3 FOREIGN KEY (business_id, approved_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_waste_logs_0 CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE customers (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name VARCHAR(150) NOT NULL,
  contact VARCHAR(150) NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_tenant (business_id, id),
  CONSTRAINT fk_customers_business FOREIGN KEY (business_id) REFERENCES businesses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cashier_shifts (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_profile_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  opened_at DATETIME(3) NOT NULL,
  opening_cash BIGINT NOT NULL,
  closed_at DATETIME(3) NULL,
  expected_cash BIGINT NULL,
  actual_cash BIGINT NULL,
  variance BIGINT NULL,
  closing_notes TEXT NULL,
  status VARCHAR(20) NOT NULL,
  approved_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cashier_shifts_tenant (business_id, id),
  CONSTRAINT fk_cashier_shifts_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_cashier_shifts_0 FOREIGN KEY (business_id, employee_profile_id) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT fk_cashier_shifts_1 FOREIGN KEY (business_id, device_id) REFERENCES authorized_devices (business_id, id),
  CONSTRAINT fk_cashier_shifts_2 FOREIGN KEY (business_id, approved_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cash_movements (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  shift_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  movement_type VARCHAR(20) NOT NULL,
  amount BIGINT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  occurred_at DATETIME(3) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cash_movements_tenant (business_id, id),
  CONSTRAINT fk_cash_movements_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_cash_movements_0 FOREIGN KEY (business_id, shift_id) REFERENCES cashier_shifts (business_id, id),
  CONSTRAINT fk_cash_movements_1 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_cash_movements_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sales (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  shift_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  cashier_profile_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  transaction_number VARCHAR(40) NOT NULL,
  status VARCHAR(20) NOT NULL,
  channel VARCHAR(20) NOT NULL,
  table_label VARCHAR(40) NULL,
  notes VARCHAR(255) NULL,
  subtotal BIGINT NOT NULL,
  discount_total BIGINT NOT NULL DEFAULT 0,
  service_charge_total BIGINT NOT NULL DEFAULT 0,
  service_charge_rate_snapshot DECIMAL(9,6) NOT NULL DEFAULT 0,
  tax_total BIGINT NOT NULL DEFAULT 0,
  rounding_amount BIGINT NOT NULL DEFAULT 0,
  grand_total BIGINT NOT NULL,
  paid_total BIGINT NOT NULL DEFAULT 0,
  change_total BIGINT NOT NULL DEFAULT 0,
  config_version INT NOT NULL,
  needs_review BOOLEAN NOT NULL DEFAULT 0,
  review_reason VARCHAR(255) NULL,
  occurred_at DATETIME(3) NOT NULL,
  received_at DATETIME(3) NOT NULL,
  completed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sales_tenant (business_id, id),
  CONSTRAINT fk_sales_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_sales_0 (business_id,transaction_number),
  KEY ix_sales_0 (business_id,occurred_at),
  KEY ix_sales_1 (business_id,needs_review),
  CONSTRAINT fk_sales_0 FOREIGN KEY (business_id, device_id) REFERENCES authorized_devices (business_id, id),
  CONSTRAINT fk_sales_1 FOREIGN KEY (business_id, shift_id) REFERENCES cashier_shifts (business_id, id),
  CONSTRAINT fk_sales_2 FOREIGN KEY (business_id, cashier_profile_id) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT fk_sales_3 FOREIGN KEY (business_id, customer_id) REFERENCES customers (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sale_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  item_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  item_name_snapshot VARCHAR(150) NOT NULL,
  quantity DECIMAL(18,6) NOT NULL,
  base_price_snapshot BIGINT NOT NULL,
  modifier_total_snapshot BIGINT NOT NULL DEFAULT 0,
  discount_snapshot BIGINT NOT NULL DEFAULT 0,
  tax_snapshot BIGINT NOT NULL DEFAULT 0,
  hpp_snapshot DECIMAL(18,6) NOT NULL DEFAULT 0,
  line_total BIGINT NOT NULL,
  line_hpp BIGINT NOT NULL DEFAULT 0,
  line_profit BIGINT NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sale_lines_tenant (business_id, id),
  CONSTRAINT fk_sale_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_sale_lines_0 FOREIGN KEY (business_id, sale_id) REFERENCES sales (business_id, id),
  CONSTRAINT fk_sale_lines_1 FOREIGN KEY (business_id, item_id) REFERENCES items (business_id, id),
  CONSTRAINT ck_sale_lines_0 CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sale_line_modifiers (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_line_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  modifier_option_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  modifier_name_snapshot VARCHAR(100) NOT NULL,
  price_delta_snapshot BIGINT NOT NULL,
  hpp_delta_snapshot DECIMAL(18,6) NOT NULL DEFAULT 0,
  ingredient_consumption_snapshot JSON NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sale_line_modifiers_tenant (business_id, id),
  CONSTRAINT fk_sale_line_modifiers_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_sale_line_modifiers_0 FOREIGN KEY (business_id, sale_line_id) REFERENCES sale_lines (business_id, id),
  CONSTRAINT fk_sale_line_modifiers_1 FOREIGN KEY (business_id, modifier_option_id) REFERENCES modifier_options (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_settlements (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  gross_amount BIGINT NOT NULL,
  mdr_fee BIGINT NOT NULL DEFAULT 0,
  net_amount BIGINT NOT NULL,
  settled_at DATETIME(3) NOT NULL,
  reference_number VARCHAR(80) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_settlements_tenant (business_id, id),
  CONSTRAINT fk_payment_settlements_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT ck_payment_settlements_0 CHECK (gross_amount = mdr_fee + net_amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  amount BIGINT NOT NULL,
  reference_number VARCHAR(80) NULL,
  paid_at DATETIME(3) NOT NULL,
  status VARCHAR(20) NOT NULL,
  settlement_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_tenant (business_id, id),
  CONSTRAINT fk_payments_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_payments_0 FOREIGN KEY (business_id, sale_id) REFERENCES sales (business_id, id),
  CONSTRAINT fk_payments_1 FOREIGN KEY (business_id, settlement_id) REFERENCES payment_settlements (business_id, id),
  CONSTRAINT ck_payments_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE refunds (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  shift_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  amount BIGINT NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  approved_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_refunds_tenant (business_id, id),
  CONSTRAINT fk_refunds_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_refunds_0 FOREIGN KEY (business_id, sale_id) REFERENCES sales (business_id, id),
  CONSTRAINT fk_refunds_1 FOREIGN KEY (business_id, shift_id) REFERENCES cashier_shifts (business_id, id),
  CONSTRAINT fk_refunds_2 FOREIGN KEY (business_id, approved_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_refunds_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE refund_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  refund_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_line_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  quantity DECIMAL(18,6) NOT NULL,
  amount BIGINT NOT NULL,
  tax_amount BIGINT NOT NULL DEFAULT 0,
  restock BOOLEAN NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_refund_lines_tenant (business_id, id),
  CONSTRAINT fk_refund_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_refund_lines_0 FOREIGN KEY (business_id, refund_id) REFERENCES refunds (business_id, id),
  CONSTRAINT fk_refund_lines_1 FOREIGN KEY (business_id, sale_line_id) REFERENCES sale_lines (business_id, id),
  CONSTRAINT ck_refund_lines_0 CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tax_snapshots (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  tax_profile_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  rate_snapshot DECIMAL(9,6) NOT NULL,
  calculation_mode VARCHAR(20) NOT NULL,
  taxable_base BIGINT NOT NULL,
  tax_amount BIGINT NOT NULL,
  tax_type VARCHAR(30) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tax_snapshots_tenant (business_id, id),
  CONSTRAINT fk_tax_snapshots_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_tax_snapshots_0 FOREIGN KEY (business_id, sale_id) REFERENCES sales (business_id, id),
  CONSTRAINT fk_tax_snapshots_1 FOREIGN KEY (business_id, tax_profile_id) REFERENCES tax_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE receivable_payments (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  amount BIGINT NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  paid_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_receivable_payments_tenant (business_id, id),
  CONSTRAINT fk_receivable_payments_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_receivable_payments_0 FOREIGN KEY (business_id, customer_id) REFERENCES customers (business_id, id),
  CONSTRAINT fk_receivable_payments_1 FOREIGN KEY (business_id, sale_id) REFERENCES sales (business_id, id),
  CONSTRAINT ck_receivable_payments_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_cost_entries (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sale_line_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  cost_type VARCHAR(30) NOT NULL,
  description VARCHAR(255) NULL,
  quantity DECIMAL(18,6) NOT NULL,
  unit_cost DECIMAL(18,6) NOT NULL,
  total_cost BIGINT NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_service_cost_entries_tenant (business_id, id),
  CONSTRAINT fk_service_cost_entries_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_service_cost_entries_0 FOREIGN KEY (business_id, sale_line_id) REFERENCES sale_lines (business_id, id),
  CONSTRAINT fk_service_cost_entries_1 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE chart_of_accounts (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  account_code VARCHAR(20) NOT NULL,
  account_name VARCHAR(150) NOT NULL,
  account_type VARCHAR(20) NOT NULL,
  normal_balance VARCHAR(6) NOT NULL,
  is_system_account BOOLEAN NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chart_of_accounts_tenant (business_id, id),
  CONSTRAINT fk_chart_of_accounts_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_chart_of_accounts_0 (business_id,account_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE account_mappings (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  mapping_key VARCHAR(60) NOT NULL,
  account_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_account_mappings_tenant (business_id, id),
  CONSTRAINT fk_account_mappings_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_account_mappings_0 (business_id,mapping_key),
  CONSTRAINT fk_account_mappings_0 FOREIGN KEY (business_id, account_id) REFERENCES chart_of_accounts (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE accounting_periods (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  status VARCHAR(20) NOT NULL,
  closed_at DATETIME(3) NULL,
  closed_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  snapshot_version INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_accounting_periods_tenant (business_id, id),
  CONSTRAINT fk_accounting_periods_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_accounting_periods_0 (business_id,period_start),
  CONSTRAINT fk_accounting_periods_0 FOREIGN KEY (business_id, closed_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_accounting_periods_0 CHECK (period_end >= period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE journal_entries (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  journal_number VARCHAR(40) NOT NULL,
  source_type VARCHAR(40) NOT NULL,
  source_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  journal_date DATE NOT NULL,
  description VARCHAR(255) NOT NULL,
  status VARCHAR(20) NOT NULL,
  idempotency_key VARCHAR(120) NOT NULL,
  reverses_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_journal_entries_tenant (business_id, id),
  CONSTRAINT fk_journal_entries_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_journal_entries_0 (business_id,journal_number),
  UNIQUE KEY uq_journal_entries_1 (business_id,idempotency_key),
  KEY ix_journal_entries_0 (business_id,journal_date),
  KEY ix_journal_entries_1 (business_id,source_type,source_id),
  CONSTRAINT fk_journal_entries_rev FOREIGN KEY (business_id, reverses_id) REFERENCES journal_entries (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE journal_lines (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  journal_entry_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  account_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  debit BIGINT NOT NULL DEFAULT 0,
  credit BIGINT NOT NULL DEFAULT 0,
  description VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_journal_lines_tenant (business_id, id),
  CONSTRAINT fk_journal_lines_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_journal_lines_0 FOREIGN KEY (business_id, journal_entry_id) REFERENCES journal_entries (business_id, id),
  CONSTRAINT fk_journal_lines_1 FOREIGN KEY (business_id, account_id) REFERENCES chart_of_accounts (business_id, id),
  CONSTRAINT ck_journal_lines_0 CHECK (debit >= 0 AND credit >= 0),
  CONSTRAINT ck_journal_lines_1 CHECK ((debit = 0) <> (credit = 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expense_account_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  supplier_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  expense_date DATE NOT NULL,
  amount BIGINT NOT NULL,
  payment_method VARCHAR(20) NOT NULL,
  description VARCHAR(255) NOT NULL,
  created_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_expenses_tenant (business_id, id),
  CONSTRAINT fk_expenses_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  CONSTRAINT fk_expenses_0 FOREIGN KEY (business_id, expense_account_id) REFERENCES chart_of_accounts (business_id, id),
  CONSTRAINT fk_expenses_1 FOREIGN KEY (business_id, supplier_id) REFERENCES suppliers (business_id, id),
  CONSTRAINT fk_expenses_2 FOREIGN KEY (business_id, created_by) REFERENCES employee_profiles (business_id, id),
  CONSTRAINT ck_expenses_0 CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sync_events (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  payload_hash VARCHAR(64) NOT NULL,
  status VARCHAR(20) NOT NULL,
  result_json JSON NULL,
  occurred_at DATETIME(3) NOT NULL,
  received_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sync_events_tenant (business_id, id),
  CONSTRAINT fk_sync_events_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  KEY ix_sync_events_0 (business_id,device_id,received_at),
  CONSTRAINT fk_sync_events_0 FOREIGN KEY (business_id, device_id) REFERENCES authorized_devices (business_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reporting_snapshots (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  period_type VARCHAR(10) NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  report_key VARCHAR(60) NOT NULL,
  payload_json JSON NOT NULL,
  generated_at DATETIME(3) NOT NULL,
  source_version INT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reporting_snapshots_tenant (business_id, id),
  CONSTRAINT fk_reporting_snapshots_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_reporting_snapshots_0 (business_id,report_key,period_type,period_start,period_end,source_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE google_integrations (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  provider VARCHAR(20) NOT NULL,
  google_account_email VARCHAR(190) NOT NULL,
  encrypted_refresh_token TEXT NULL,
  spreadsheet_id VARCHAR(120) NULL,
  status VARCHAR(20) NOT NULL,
  connected_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_google_integrations_tenant (business_id, id),
  CONSTRAINT fk_google_integrations_business FOREIGN KEY (business_id) REFERENCES businesses (id),
  UNIQUE KEY uq_google_integrations_0 (business_id,provider)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE spreadsheet_sync_logs (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  spreadsheet_id VARCHAR(120) NOT NULL,
  sheet_name VARCHAR(80) NOT NULL,
  sync_range VARCHAR(60) NULL,
  source_version INT NOT NULL,
  status VARCHAR(20) NOT NULL,
  error_message TEXT NULL,
  synced_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_spreadsheet_sync_logs_tenant (business_id, id),
  CONSTRAINT fk_spreadsheet_sync_logs_business FOREIGN KEY (business_id) REFERENCES businesses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE email_delivery_logs (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  business_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  recipient VARCHAR(190) NOT NULL,
  report_type VARCHAR(40) NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  status VARCHAR(20) NOT NULL,
  provider_message_id VARCHAR(190) NULL,
  sent_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_email_delivery_logs_tenant (business_id, id),
  CONSTRAINT fk_email_delivery_logs_business FOREIGN KEY (business_id) REFERENCES businesses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
