import os
import random
from datetime import datetime, timedelta

def generate_sales():
    start_date = datetime(2025, 6, 1)
    end_date = datetime(2026, 5, 31)
    current_date = start_date
    
    # Define product sales configurations
    # product_id: (mean_daily_qty, std_dev, seasonality_type)
    # 1: Laptop (SKU: TECH-LAP-001) - ~0.2 per day
    # 2: Smartphone (SKU: TECH-PHN-002) - ~0.8 per day
    # 3: Leather Jacket (SKU: CLTH-JKT-001) - ~0.15 per day, winter multiplier
    # 4: Organic Coffee (SKU: FOOD-COF-001) - ~4.0 per day
    # 5: Ergonomic Chair (SKU: OFFC-CHR-001) - ~0.1 per day
    # 6: Wireless Mouse (SKU: TECH-MOU-003) - ~1.2 per day
    
    prices = {
        1: 800.00,
        2: 500.00,
        3: 120.00,
        4: 8.50,
        5: 150.00,
        6: 25.00
    }
    
    sql_statements = []
    sql_statements.append("USE smart_stock_ai;\n")
    sql_statements.append("TRUNCATE TABLE sales_history;\n")
    sql_statements.append("INSERT INTO sales_history (product_id, quantity, sale_date, unit_price) VALUES \n")
    
    values = []
    
    while current_date <= end_date:
        date_str = current_date.strftime("%Y-%m-%d")
        month = current_date.month
        day_of_week = current_date.weekday() # 0 = Monday, 6 = Sunday
        
        for prod_id, price in prices.items():
            qty = 0
            # Weekly variations (higher sales on weekends: Friday/Saturday/Sunday)
            weekend_multiplier = 1.3 if day_of_week >= 4 else 0.85
            
            if prod_id == 1: # Laptop
                if random.random() < 0.15 * weekend_multiplier:
                    qty = random.randint(1, 2)
            elif prod_id == 2: # Smartphone
                if random.random() < 0.4 * weekend_multiplier:
                    qty = random.randint(1, 3)
            elif prod_id == 3: # Leather Jacket (Winter seasonality: Nov, Dec, Jan, Feb)
                season_mult = 2.5 if month in [11, 12, 1, 2] else (0.2 if month in [6, 7, 8] else 0.8)
                if random.random() < 0.1 * weekend_multiplier * season_mult:
                    qty = random.randint(1, 2)
            elif prod_id == 4: # Organic Coffee
                qty = max(0, int(random.normalvariate(4.5, 1.5) * weekend_multiplier))
            elif prod_id == 5: # Ergonomic Chair
                if random.random() < 0.08 * weekend_multiplier:
                    qty = 1
            elif prod_id == 6: # Wireless Mouse
                if random.random() < 0.5 * weekend_multiplier:
                    qty = random.randint(1, 4)
            
            if qty > 0:
                values.append(f"({prod_id}, {qty}, '{date_str}', {price})")
                
        current_date += timedelta(days=1)
        
    # Write in chunks of 500 records to prevent long queries
    chunk_size = 500
    for i in range(0, len(values), chunk_size):
        chunk = values[i:i+chunk_size]
        if i + chunk_size >= len(values):
            sql_statements.append(",\n".join(chunk) + ";\n")
        else:
            sql_statements.append(",\n".join(chunk) + ";\n\nINSERT INTO sales_history (product_id, quantity, sale_date, unit_price) VALUES \n")
            
    output_dir = "database"
    os.makedirs(output_dir, exist_ok=True)
    with open("database/seed_sales.sql", "w") as f:
        f.writelines(sql_statements)
        
    print(f"Generated seed_sales.sql with {len(values)} sales records.")

if __name__ == "__main__":
    generate_sales()
