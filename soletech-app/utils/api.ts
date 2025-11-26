import AsyncStorage from "@react-native-async-storage/async-storage"

const API_BASE_URL = "http://192.168.56.1:8000/API"

const apiCall = async (
  endpoint: string,
  method: "GET" | "POST" | "PUT" | "DELETE" = "GET",
  body?: any
) => {
  try {
    const options: RequestInit = {
      method,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
    }

    if (body) {
      options.body = JSON.stringify(body)
    }

    const response = await fetch(`${API_BASE_URL}${endpoint}`, options)

    // Check for non-200
    if (!response.ok) {
      const errData = await response.json().catch(() => ({}))
      throw new Error(errData.message || "API request failed")
    }

    const data = await response.json()
    return data
  } catch (error) {
    console.error("API Error:", error)
    throw error
  }
}

// === Auth ===
export const loginUser = async (username: string, password: string) => {
  const response = await apiCall("/login_mobile.php", "POST", { username, password })
  if (response.status === "success") {
    await AsyncStorage.setItem("userData", JSON.stringify(response.user))
    await AsyncStorage.setItem("userRole", response.role)
  }
  return response
}

export const logoutUser = async () => {
  await AsyncStorage.removeItem("userData")
  await AsyncStorage.removeItem("userRole")
}

// === Dashboard & Data ===
export const getDashboardData = async () => apiCall("/dashboard.php", "GET")
export const getSubscriptionData = async () => apiCall("/subscription_data.php", "GET")
export const updateSubscription = async (planId: number) =>
  apiCall("/subscription_update.php", "POST", { plan_id: planId })

export const getInventory = async () => apiCall("/inventory.php", "GET")
export const getOrders = async () => apiCall("/orders.php", "GET")


// === Statistics ===

export interface StatisticsData {
  topSoldItems: any[];
  chartLabels: string[];
  chartValues: number[];
  months: string[];
  income: number[];
  soldItems: number;
  currentIncome: number;
  lastIncome: number;
  inventoryStats: {
    total_items: number;
    in_stock: number;
    low_stock: number;
    out_of_stock: number;
    total_value: number;
    low_stock_value: number;
  };
  stockIn: { item_quantity: number };
  outDelivery: { out_delivery: number };
  outPickup: { out_pickup: number };
}

export const getStatistics = async (month?: string) => {
  try {
    // 1️⃣ Get user ID from AsyncStorage
    const userDataStr = await AsyncStorage.getItem("userData");
    if (!userDataStr) throw new Error("User not logged in");

    const userObj = JSON.parse(userDataStr);
    const userId = userObj.user_id ?? userObj.id ?? null;

    if (!userId) throw new Error("Invalid user ID in storage");

    // 2️⃣ Prepare month
    const monthStr =
      month ??
      `${new Date().getFullYear()}-${(new Date().getMonth() + 1)
        .toString()
        .padStart(2, "0")}`;

    console.log("Fetching statistics for user_id:", userId, "month:", monthStr);

    // 3️⃣ Call statistics API
    const response = await fetch("http://192.168.56.1:8000/API/statistics.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({ user_id: userId, month: monthStr }),
    });

    const text = await response.text(); // raw response
    console.log("Raw API response:", text);

    let data;
    try {
      data = JSON.parse(text);
    } catch (err) {
      throw new Error("Invalid JSON response from API");
    }

    if (!response.ok || data.error) {
      const message = data.error || "API request failed";
      throw new Error(message);
    }

    // 4️⃣ Normalize data
    const topSoldItems = data.top_sold_items ?? [];
    const chartLabels = data.chartLabels ?? [];
    const chartValues = (data.chartValues ?? []).map((v: any) => Number(v));
    const months = data.months ?? [];
    const income = (data.income ?? []).map((v: any) => Number(v));
    const soldItems = Number(data.sold_item ?? 0);
    const currentIncome = Number(data.current_income ?? 0);
    const lastIncome = Number(data.last_income ?? 0);

    const inventoryStats = {
      total_items: Number(data.inventory_stats?.total_items ?? 0),
      in_stock: Number(data.inventory_stats?.in_stock ?? 0),
      low_stock: Number(data.inventory_stats?.low_stock ?? 0),
      out_of_stock: Number(data.inventory_stats?.out_of_stock ?? 0),
      total_value: Number(data.inventory_stats?.total_value ?? 0),
      low_stock_value: Number(data.inventory_stats?.low_stock_value ?? 0),
    };

    const stockIn = { item_quantity: Number(data.stock_in?.item_quantity ?? 0) };
    const outDelivery = { out_delivery: Number(data.out_delivery?.out_delivery ?? 0) };
    const outPickup = { out_pickup: Number(data.out_pickup?.out_pickup ?? 0) };

    // ✅ New inventory per-item data
    const inventoryLabels = data.inventoryLabels ?? [];
    const inventoryValues = (data.inventoryValues ?? []).map((v: any) => Number(v));

    return {
      topSoldItems,
      chartLabels,
      chartValues,
      months,
      income,
      soldItems,
      currentIncome,
      lastIncome,
      inventoryStats,
      stockIn,
      outDelivery,
      outPickup,
      inventoryLabels,
      inventoryValues,
    };
  } catch (error: any) {
    console.error("Failed to load statistics:", error.message);
    throw error; // rethrow so calling code can handle it
  }
};

export const fetchStatisticsWithDateRange = async (
  startDate: string,
  endDate: string
) => {
  try {
    const userDataStr = await AsyncStorage.getItem("userData")
    if (!userDataStr) throw new Error("User not logged in")

    const userObj = JSON.parse(userDataStr)
    const userId = userObj.user_id ?? userObj.id

    const response = await fetch("http://192.168.56.1:8000/API/stats.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({
        user_id: userId,
        start_date: startDate,
        end_date: endDate,
      }),
    })

    if (!response.ok) throw new Error("Failed to fetch statistics")
    return await response.json()
  } catch (error) {
    console.error("Error fetching statistics:", error)
    throw error
  }
}

export const fetchRecentSales = async (startDate: string, endDate: string) => {
  try {
    const userDataStr = await AsyncStorage.getItem("userData")
    if (!userDataStr) throw new Error("User not logged in")

    const userObj = JSON.parse(userDataStr)
    const userId = userObj.user_id ?? userObj.id

    const response = await fetch("http://192.168.56.1:8000/API/recent_sales.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({
        user_id: userId,
        start_date: startDate,
        end_date: endDate,
      }),
    })

    if (!response.ok) throw new Error("Failed to fetch recent sales")
    return await response.json()
  } catch (error) {
    console.error("Error fetching recent sales:", error)
    throw error
  }
}

export const fetchItemSalesSummary = async (
  startDate: string,
  endDate: string
) => {
  try {
    const userDataStr = await AsyncStorage.getItem("userData")
    if (!userDataStr) throw new Error("User not logged in")

    const userObj = JSON.parse(userDataStr)
    const userId = userObj.user_id ?? userObj.id

    const response = await fetch("http://192.168.56.1:8000/API/item_summary.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({
        user_id: userId,
        start_date: startDate,
        end_date: endDate,
      }),
    })

    if (!response.ok) throw new Error("Failed to fetch item summary")
    return await response.json()
  } catch (error) {
    console.error("Error fetching item summary:", error)
    throw error
  }
}

// === Pickup & Latest Orders ===
export const getPickupOrders = async (userId: number) =>
  apiCall("/pickup_orders.php", "POST", { user_id: userId })

export const getLatestOrders = async (userId: number) =>
  apiCall("/latest_orders.php", "POST", { user_id: userId })
