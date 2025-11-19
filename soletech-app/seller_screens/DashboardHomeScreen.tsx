"use client"

import { useState, useCallback, useEffect } from "react"
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  Alert,
  RefreshControl,
  FlatList,
  Modal,
  TextInput,
  Dimensions,
} from "react-native"
import { useFocusEffect } from "@react-navigation/native"
import AsyncStorage from "@react-native-async-storage/async-storage"
import {
  getStatistics,
  getPickupOrders,
  getLatestOrders,
  getSubscriptionData,
  updateSubscription,
} from "../utils/api"

interface OverviewStats {
  total_orders: number
  total_income: number
  total_quantity: number
  total_products: number
  avg_order_value: number
}

interface RecentSale {
  checkout_id: string
  product_name: string
  quantity: number
  item_subtotal: number
  order_date: string
}

interface ItemSummary {
  product_id: string
  product_name: string
  orders_count: number
  total_quantity_sold: number
  avg_price: number
  total_revenue: number
}

export default function DashboardHomeScreen({ navigation }: { navigation: any }) {
  const [userPlan, setUserPlan] = useState("Free")
  const [username, setUsername] = useState("")
  const [latestOrders, setLatestOrders] = useState<any[]>([])
  const [toBePickup, setToBePickup] = useState<any[]>([])
  const [subscriptionData, setSubscriptionData] = useState<any>(null)
  const [userId, setUserId] = useState<number | null>(null)
  const [refreshing, setRefreshing] = useState(false)
  const [overviewStats, setOverviewStats] = useState<OverviewStats>({
    total_orders: 0,
    total_income: 0,
    total_quantity: 0,
    total_products: 0,
    avg_order_value: 0,
  })
  const [recentSales, setRecentSales] = useState<RecentSale[]>([])
  const [itemSummary, setItemSummary] = useState<ItemSummary[]>([])
  const [subscriptionModalVisible, setSubscriptionModalVisible] = useState(false)
  const [selectedDateRange, setSelectedDateRange] = useState("this_month")

  // Load user data from AsyncStorage
  const loadUserData = async () => {
    try {
      const storedUser = await AsyncStorage.getItem("userData")
      if (storedUser) {
        const user = JSON.parse(storedUser)
        setUsername(user.username || user.name)
        setUserPlan(user.plan || "Free")
        setUserId(user.id || user.user_id)
      }
    } catch (error) {
      console.error("Failed to load user data:", error)
    }
  }

  // Calculate date range based on preset
  const getDateRange = (preset: string) => {
    const today = new Date()
    let startDate = new Date()

    switch (preset) {
      case "this_month":
        startDate = new Date(today.getFullYear(), today.getMonth(), 1)
        break
      case "last_month":
        startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1)
        const lastDayPrevMonth = new Date(today.getFullYear(), today.getMonth(), 0)
        return {
          start: startDate.toISOString().split("T")[0],
          end: lastDayPrevMonth.toISOString().split("T")[0],
        }
      case "last_30":
        startDate = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000)
        break
      default:
        startDate = new Date(today.getFullYear(), today.getMonth(), 1)
    }

    return {
      start: startDate.toISOString().split("T")[0],
      end: today.toISOString().split("T")[0],
    }
  }

  const loadDashboardData = async () => {
    if (!userId) return
    setRefreshing(true)
    try {
      // Fetch statistics with date range
      const dateRange = getDateRange(selectedDateRange)
      const statsRes = await getStatistics()

      // Parse the response
      if (statsRes) {
        setOverviewStats({
          total_orders: statsRes.topSoldItems?.length || 0,
          total_income: statsRes.currentIncome || 0,
          total_quantity: statsRes.soldItems || 0,
          total_products: statsRes.inventoryStats?.total_items || 0,
          avg_order_value: statsRes.currentIncome / Math.max(statsRes.topSoldItems?.length || 1, 1),
        })

        // Mock recent sales for now - would come from actual API
        setRecentSales([])
        setItemSummary(statsRes.topSoldItems || [])
      }

      const latestOrdersRes = await getLatestOrders(userId)
      setLatestOrders(latestOrdersRes.latestOrderData || [])

      const pickupRes = await getPickupOrders(userId)
      setToBePickup(pickupRes.pickupData || [])

      const subscriptionRes = await getSubscriptionData()
      setSubscriptionData(subscriptionRes || null)
    } catch (error) {
      console.error("Error loading dashboard data:", error)
      Alert.alert("Error", "Failed to load dashboard data")
    } finally {
      setRefreshing(false)
    }
  }

  useFocusEffect(
    useCallback(() => {
      loadUserData()
    }, [])
  )

  useEffect(() => {
    if (userId) {
      loadDashboardData()
    }
  }, [userId, selectedDateRange])

  const handleSubscribeToPlan = async (planId: number) => {
    try {
      await updateSubscription(planId)
      Alert.alert("Success", "Subscription updated successfully")
      setSubscriptionModalVisible(false)
      loadDashboardData()
    } catch (error) {
      Alert.alert("Error", "Failed to update subscription")
    }
  }

  return (
    <ScrollView
      style={styles.container}
      refreshControl={
        <RefreshControl refreshing={refreshing} onRefresh={loadDashboardData} />
      }
    >
      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.headerTitle}>Dashboard</Text>
          <Text style={styles.welcomeText}>Welcome back, {username}</Text>
        </View>
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Current Subscription</Text>
        <View style={styles.subscriptionSummary}>
          <View>
            <Text style={styles.subscriptionLabel}>Current Plan</Text>
            <Text style={styles.subscriptionPlan}>{userPlan}</Text>
            {subscriptionData?.next_billing && (
              <Text style={styles.subscriptionDate}>
                Next billing: {new Date(subscriptionData.next_billing).toLocaleDateString()}
              </Text>
            )}
          </View>
          <TouchableOpacity
            style={styles.manageButton}
            onPress={() => setSubscriptionModalVisible(true)}
          >
            <Text style={styles.manageButtonText}>Manage</Text>
          </TouchableOpacity>
        </View>
      </View>

      <View style={styles.filterCard}>
        <Text style={styles.filterTitle}>Sales Statistics</Text>
        <View style={styles.filterButtonsContainer}>
          {["this_month", "last_month", "last_30"].map((preset) => (
            <TouchableOpacity
              key={preset}
              style={[
                styles.filterButton,
                selectedDateRange === preset && styles.filterButtonActive,
              ]}
              onPress={() => setSelectedDateRange(preset)}
            >
              <Text
                style={[
                  styles.filterButtonText,
                  selectedDateRange === preset && styles.filterButtonTextActive,
                ]}
              >
                {preset === "this_month"
                  ? "This Month"
                  : preset === "last_month"
                    ? "Last Month"
                    : "Last 30 Days"}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      <View style={styles.overviewContainer}>
        <View style={[styles.statCard, { flex: 1 }]}>
          <Text style={styles.statLabel}>Orders</Text>
          <Text style={styles.statValue}>{overviewStats.total_orders}</Text>
        </View>
        <View style={[styles.statCard, { flex: 1 }]}>
          <Text style={styles.statLabel}>Total Sales</Text>
          <Text style={styles.statValue}>₱{overviewStats.total_income.toFixed(2)}</Text>
        </View>
        <View style={[styles.statCard, { flex: 1 }]}>
          <Text style={styles.statLabel}>Quantity</Text>
          <Text style={styles.statValue}>{overviewStats.total_quantity}</Text>
        </View>
      </View>

      <View style={styles.overviewContainer}>
        <View style={[styles.statCard, { flex: 1 }]}>
          <Text style={styles.statLabel}>Avg Order</Text>
          <Text style={styles.statValue}>₱{overviewStats.avg_order_value.toFixed(2)}</Text>
        </View>
        <View style={[styles.statCard, { flex: 1 }]}>
          <Text style={styles.statLabel}>Products</Text>
          <Text style={styles.statValue}>{overviewStats.total_products}</Text>
        </View>
      </View>

      {/* Latest Orders */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>Latest Orders</Text>
        {latestOrders.length > 0 ? (
          <FlatList
            scrollEnabled={false}
            data={latestOrders}
            renderItem={({ item, index }) => (
              <View key={index} style={styles.orderRow}>
                <View>
                  <Text style={styles.orderCustomer}>{item.BUYER || item.customer}</Text>
                  <Text style={styles.orderStatus}>{item.PAYMENT || item.status}</Text>
                </View>
                <Text style={styles.orderAmount}>{item.QUANTITY || item.amount}</Text>
              </View>
            )}
            keyExtractor={(_, index) => `order-${index}`}
          />
        ) : (
          <Text style={styles.emptyText}>No latest orders</Text>
        )}
      </View>

      {/* To Be Pickup */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>To Be Picked Up</Text>
        {toBePickup.length > 0 ? (
          <FlatList
            scrollEnabled={false}
            data={toBePickup}
            renderItem={({ item, index }) => (
              <View key={index} style={styles.pickupRow}>
                <View>
                  <Text style={styles.pickupItem}>{item.BUYER || item.item}</Text>
                  <Text style={styles.pickupQty}>Qty: {item.QUANTITY || item.quantity}</Text>
                </View>
                <Text style={styles.pickupDate}>{item.PICKUP_DATE || item.date}</Text>
              </View>
            )}
            keyExtractor={(_, index) => `pickup-${index}`}
          />
        ) : (
          <Text style={styles.emptyText}>No pickups pending</Text>
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.cardTitle}>Item Sales Summary</Text>
        {itemSummary.length > 0 ? (
          <View>
            {itemSummary.slice(0, 5).map((item, index) => (
              <View key={index} style={styles.itemRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.itemName}>{item.product_name}</Text>
                  <Text style={styles.itemStats}>
                    Qty: {item.total_quantity_sold} | Revenue: ₱{item.total_revenue?.toFixed(2)}
                  </Text>
                </View>
              </View>
            ))}
          </View>
        ) : (
          <Text style={styles.emptyText}>No item sales data</Text>
        )}
      </View>

      {/* Subscription Modal */}
      <Modal visible={subscriptionModalVisible} transparent={true} animationType="slide">
        <View style={styles.modalOverlay}>
          <View style={styles.modalContent}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Manage Subscription</Text>
              <TouchableOpacity onPress={() => setSubscriptionModalVisible(false)}>
                <Text style={styles.closeButton}>✕</Text>
              </TouchableOpacity>
            </View>

            <ScrollView style={styles.modalBody}>
              <View style={styles.currentPlanSection}>
                <Text style={styles.sectionTitle}>Current Plan</Text>
                <Text style={styles.currentPlanName}>{userPlan}</Text>
                {subscriptionData?.price && (
                  <Text style={styles.currentPlanPrice}>₱{subscriptionData.price}/month</Text>
                )}
                {subscriptionData?.next_billing && (
                  <Text style={styles.billingDate}>
                    Next billing: {new Date(subscriptionData.next_billing).toLocaleDateString()}
                  </Text>
                )}
              </View>

              <View style={styles.plansSection}>
                <Text style={styles.sectionTitle}>Available Plans</Text>
                {["Free", "Premium", "Enterprise"].map((plan, index) => (
                  <TouchableOpacity
                    key={index}
                    style={[
                      styles.planOption,
                      userPlan === plan && styles.planOptionActive,
                    ]}
                    onPress={() => handleSubscribeToPlan(index + 1)}
                  >
                    <Text
                      style={[
                        styles.planOptionName,
                        userPlan === plan && styles.planOptionNameActive,
                      ]}
                    >
                      {plan}
                    </Text>
                    {userPlan === plan && (
                      <Text style={styles.currentBadge}>Current</Text>
                    )}
                  </TouchableOpacity>
                ))}
              </View>
            </ScrollView>
          </View>
        </View>
      </Modal>
    </ScrollView>
  )
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#c4a079", padding: 16 },
  header: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 20,
    backgroundColor: "#e9e5e0",
    padding: 16,
    borderRadius: 12,
  },
  headerTitle: { fontSize: 24, fontWeight: "bold", color: "#5d4e37" },
  welcomeText: { fontSize: 14, color: "#8b4513", marginTop: 4 },
  card: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 16,
    marginBottom: 16,
    borderWidth: 2,
    borderColor: "#deb887",
  },
  filterCard: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 16,
    marginBottom: 16,
    borderWidth: 2,
    borderColor: "#deb887",
  },
  filterTitle: { fontSize: 16, fontWeight: "bold", color: "#8b4513", marginBottom: 12 },
  filterButtonsContainer: {
    flexDirection: "row",
    gap: 8,
    flexWrap: "wrap",
  },
  filterButton: {
    paddingVertical: 8,
    paddingHorizontal: 12,
    borderRadius: 8,
    backgroundColor: "#f5f5f5",
    borderWidth: 1,
    borderColor: "#deb887",
  },
  filterButtonActive: {
    backgroundColor: "#8b4513",
    borderColor: "#8b4513",
  },
  filterButtonText: { fontSize: 12, color: "#5d4e37", fontWeight: "600" },
  filterButtonTextActive: { color: "#fff" },
  overviewContainer: {
    flexDirection: "row",
    gap: 12,
    marginBottom: 16,
  },
  statCard: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 12,
    borderWidth: 2,
    borderColor: "#deb887",
    alignItems: "center",
  },
  statLabel: { fontSize: 12, color: "#8b4513", marginBottom: 8, fontWeight: "600" },
  statValue: { fontSize: 18, fontWeight: "bold", color: "#5d4e37" },
  cardTitle: { fontSize: 18, fontWeight: "bold", color: "#8b4513", marginBottom: 12 },
  subscriptionSummary: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  subscriptionLabel: { fontSize: 12, color: "#666" },
  subscriptionPlan: { fontSize: 18, fontWeight: "bold", color: "#cc6d2a", marginVertical: 4 },
  subscriptionDate: { fontSize: 11, color: "#999" },
  manageButton: {
    backgroundColor: "#deb887",
    paddingVertical: 8,
    paddingHorizontal: 16,
    borderRadius: 8,
  },
  manageButtonText: { color: "#fff", fontWeight: "600", fontSize: 12 },
  orderRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: "#deb887",
  },
  orderCustomer: { fontSize: 14, fontWeight: "600", color: "#333" },
  orderStatus: { fontSize: 12, color: "#666", marginTop: 4 },
  orderAmount: { fontSize: 14, fontWeight: "bold", color: "#8b4513" },
  pickupRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: "#deb887",
  },
  pickupItem: { fontSize: 14, fontWeight: "600", color: "#333" },
  pickupQty: { fontSize: 12, color: "#666", marginTop: 4 },
  pickupDate: { fontSize: 12, color: "#999" },
  itemRow: {
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: "#deb887",
  },
  itemName: { fontSize: 14, fontWeight: "600", color: "#333" },
  itemStats: { fontSize: 12, color: "#666", marginTop: 4 },
  emptyText: { color: "#999", textAlign: "center", paddingVertical: 12 },
  modalOverlay: {
    flex: 1,
    backgroundColor: "rgba(0,0,0,0.5)",
    justifyContent: "flex-end",
  },
  modalContent: {
    backgroundColor: "#fff8ef",
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    maxHeight: "80%",
  },
  modalHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    paddingHorizontal: 20,
    paddingVertical: 16,
    borderBottomWidth: 1,
    borderBottomColor: "#deb887",
  },
  modalTitle: { fontSize: 18, fontWeight: "bold", color: "#8b4513" },
  closeButton: { fontSize: 24, color: "#8b4513" },
  modalBody: { padding: 20 },
  currentPlanSection: {
    backgroundColor: "#f5f5f5",
    borderRadius: 12,
    padding: 16,
    marginBottom: 24,
    borderWidth: 2,
    borderColor: "#deb887",
  },
  sectionTitle: { fontSize: 14, fontWeight: "bold", color: "#8b4513", marginBottom: 8 },
  currentPlanName: { fontSize: 20, fontWeight: "bold", color: "#cc6d2a", marginBottom: 8 },
  currentPlanPrice: { fontSize: 16, color: "#5d4e37", marginBottom: 8 },
  billingDate: { fontSize: 12, color: "#666" },
  plansSection: { marginBottom: 24 },
  planOption: {
    backgroundColor: "#f5f5f5",
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    borderWidth: 2,
    borderColor: "#deb887",
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  planOptionActive: { backgroundColor: "#e9e5e0", borderColor: "#8b4513" },
  planOptionName: { fontSize: 16, fontWeight: "600", color: "#5d4e37" },
  planOptionNameActive: { color: "#8b4513" },
  currentBadge: { fontSize: 12, fontWeight: "bold", color: "#8b4513" },
})
