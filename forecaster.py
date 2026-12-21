import os
import sys
import json
import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from sklearn.linear_model import LinearRegression

def run_forecasting(products_csv, sales_csv):
    try:
        # 1. Load data
        if not os.path.exists(products_csv) or not os.path.exists(sales_csv):
            return {"status": "error", "message": "Input data files missing."}
            
        products_df = pd.read_csv(products_csv)
        sales_df = pd.read_csv(sales_csv)
        
        # Parse dates
        sales_df['sale_date'] = pd.to_datetime(sales_df['sale_date'])
        
        forecast_results = {}
        
        # Lead time and safety stock parameters
        LEAD_TIME_DAYS = 7
        SAFETY_STOCK_DAYS = 3
        
        for _, prod in products_df.iterrows():
            prod_id = int(prod['id'])
            sku = prod['sku']
            name = prod['name']
            current_qty = int(prod['quantity'])
            min_stock = int(prod['min_stock_level'])
            
            # Filter sales for this product
            p_sales = sales_df[sales_df['product_id'] == prod_id].copy()
            
            # A. Calculate Average Daily Sales (Velocity)
            # Use last 30 days of sales history, or overall average if history is short
            max_date = sales_df['sale_date'].max()
            last_30_days = p_sales[p_sales['sale_date'] >= (max_date - timedelta(days=30))]
            
            if not last_30_days.empty:
                daily_sales_mean = last_30_days['quantity'].sum() / 30.0
            elif not p_sales.empty:
                # Fallback to overall mean
                span_days = (p_sales['sale_date'].max() - p_sales['sale_date'].min()).days + 1
                daily_sales_mean = p_sales['quantity'].sum() / max(1, span_days)
            else:
                daily_sales_mean = 0.0
                
            # Round daily sales mean to 4 decimal places
            daily_sales_mean = round(daily_sales_mean, 4)
            
            # B. Fit Linear Regression on Monthly Aggregated Sales
            predicted_next_month_demand = 0
            trend_slope = 0.0
            
            if not p_sales.empty:
                # Group sales by Year-Month
                p_sales['year_month'] = p_sales['sale_date'].dt.to_period('M')
                monthly_sales = p_sales.groupby('year_month')['quantity'].sum().reset_index()
                
                # Sort chronologically
                monthly_sales = monthly_sales.sort_values('year_month')
                
                # We need at least 3 months to fit a sensible linear trend
                if len(monthly_sales) >= 3:
                    # Create features (month indices: 1, 2, 3...)
                    X = np.arange(1, len(monthly_sales) + 1).reshape(-1, 1)
                    y = monthly_sales['quantity'].values
                    
                    model = LinearRegression()
                    model.fit(X, y)
                    
                    # Predict for the next month index (N + 1)
                    next_month_idx = len(monthly_sales) + 1
                    pred = model.predict(np.array([[next_month_idx]]))[0]
                    predicted_next_month_demand = max(0, int(round(pred)))
                    trend_slope = float(model.coef_[0])
                else:
                    # Fallback to simple average monthly sales if data points are sparse
                    predicted_next_month_demand = int(round(p_sales['quantity'].sum() / max(1, (len(monthly_sales)))))
            else:
                predicted_next_month_demand = 0
                
            # C. Calculate Reorder Recommendation
            # Formula: ReorderPoint = (DailySales * LeadTime) + SafetyStock
            # SafetyStock = DailySales * SafetyStockDays
            # RecommendedReorderQty = ReorderPoint - CurrentQty (if stock is below ReorderPoint)
            
            reorder_point = (daily_sales_mean * LEAD_TIME_DAYS) + (daily_sales_mean * SAFETY_STOCK_DAYS)
            reorder_point = int(round(reorder_point))
            
            reorder_alert = current_qty <= reorder_point or current_qty <= min_stock
            
            if reorder_alert:
                # Calculate recommended order quantity: round up to nearest sensible batch (e.g., multiplier of 5 or 10, or just standard deficit)
                deficit = reorder_point - current_qty
                # Recommend filling up to 1.5 times next month's predicted demand, or at least a minimal safety batch
                recommended_qty = max(10, int(round(deficit + predicted_next_month_demand)))
            else:
                recommended_qty = 0
                
            # D. Predict Stock-Out Date (Days until depletion)
            days_to_stockout = None
            stockout_date_str = "N/A"
            stockout_warning = False
            
            if current_qty == 0:
                days_to_stockout = 0
                stockout_date_str = "IMMEDIATE"
                stockout_warning = True
            elif daily_sales_mean > 0:
                days = current_qty / daily_sales_mean
                days_to_stockout = int(round(days))
                
                # Predict date
                predicted_date = datetime.now() + timedelta(days=days_to_stockout)
                stockout_date_str = predicted_date.strftime("%Y-%m-%d")
                
                # Warn if stock out is predicted within 15 days
                if days_to_stockout <= 15:
                    stockout_warning = True
            else:
                days_to_stockout = 999 # Safe
                stockout_date_str = "Safe (> 6 months)"
                
            forecast_results[str(prod_id)] = {
                "product_id": prod_id,
                "sku": sku,
                "name": name,
                "current_qty": current_qty,
                "min_stock": min_stock,
                "daily_velocity": daily_sales_mean,
                "forecast_demand": predicted_next_month_demand,
                "trend_slope": round(trend_slope, 2),
                "reorder_point": reorder_point,
                "reorder_alert": bool(reorder_alert),
                "recommended_reorder_qty": recommended_qty,
                "days_to_stockout": days_to_stockout,
                "stockout_date": stockout_date_str,
                "stockout_warning": bool(stockout_warning)
            }
            
        return {"status": "success", "results": forecast_results}
        
    except Exception as e:
        return {"status": "error", "message": str(e)}

if __name__ == "__main__":
    if len(sys.argv) < 3:
        print(json.dumps({"status": "error", "message": "Usage: python forecaster.py <products_csv> <sales_csv>"}))
        sys.exit(1)
        
    p_csv = sys.argv[1]
    s_csv = sys.argv[2]
    
    output = run_forecasting(p_csv, s_csv)
    print(json.dumps(output))
