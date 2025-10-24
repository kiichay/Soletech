"use client"

import { useState, useCallback, useEffect } from "react"
import { View, Text, ScrollView, StyleSheet, TouchableOpacity, Image, Alert, RefreshControl } from "react-native"
import { useFocusEffect } from "@react-navigation/native"
import AsyncStorage from "@react-native-async-storage/async-storage"
import { logoutUser, getPickupOrders, getLatestOrders, getSubscriptionData } from "../utils/api"

export default function DashboardHomeScreen({ navigation }: { navigation: any }) {
  const [userPlan, setUserPlan] = useState("Free")
  const [username, setUsername] = useState("")
  const [latestOrders, setLatestOrders] = useState<any[]>([])
  const [toBePickup, setToBePickup] = useState<any[]>([])
  const [subscriptionData, setSubscriptionData] = useState<any>(null)
  const [userId, setUserId] = useState<number | null>(null)
  const [refreshing, setRefreshing] = useState(false)

  // Load user data from AsyncStorage
  const loadUserData = async () => {
    try {
      const storedUser = await AsyncStorage.getItem("userData")
      if (storedUser) {
        const user = JSON.parse(storedUser)
        setUsername(user.username)
        setUserPlan(user.plan || "Free")
        setUserId(user.user_id || user.id || null)
      }
    } catch (error) {
      console.error("Failed to load user data:", error)
    }
  }

  const loadDashboardData = async () => {
    if (!userId) return
    setRefreshing(true)
    try {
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
  }, [userId])

  const handleLogout = async () => {
    Alert.alert("Logout", "Are you sure you want to logout?", [
      { text: "Cancel", style: "cancel" },
      {
        text: "Logout",
        onPress: async () => {
          try {
            await logoutUser()
            navigation.reset({
              index: 0,
              routes: [{ name: "Login" }],
            })
          } catch (error) {
            Alert.alert("Error", "Failed to logout")
          }
        },
      },
    ])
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
          <Text style={styles.welcomeText}>Welcome, {username}</Text>
        </View>
        <TouchableOpacity onPress={handleLogout}>
          <Image source={require("../assets/logo.png")} style={styles.profileImage} />
        </TouchableOpacity>
      </View>

      {/* User Info Card */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>Account Information</Text>
        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>Username:</Text>
          <Text style={styles.infoValue}>{username}</Text>
        </View>
        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>Current Plan:</Text>
          <Text style={[styles.infoValue, { color: "#cc6d2a", fontWeight: "bold" }]}>{userPlan}</Text>
        </View>
      </View>

      {/* Latest Orders */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>Latest Orders</Text>
        {latestOrders.length > 0 ? (
          latestOrders.map((order, index) => (
            <View key={index} style={styles.orderRow}>
              <View>
                <Text style={styles.orderCustomer}>{order.BUYER || order.customer}</Text>
                <Text style={styles.orderStatus}>{order.PAYMENT || order.status}</Text>
              </View>
              <Text style={styles.orderAmount}>{order.QUANTITY || order.amount}</Text>
            </View>
          ))
        ) : (
          <Text style={{ color: "#999", textAlign: "center" }}>No latest orders</Text>
        )}
      </View>

      {/* To Be Pickup */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>To Be Pickup</Text>
        {toBePickup.length > 0 ? (
          toBePickup.map((item, index) => (
            <View key={index} style={styles.pickupRow}>
              <View>
                <Text style={styles.pickupItem}>{item.BUYER || item.item}</Text>
                <Text style={styles.pickupQty}>Qty: {item.QUANTITY || item.quantity}</Text>
              </View>
              <Text style={styles.pickupDate}>{item.PICKUP_DATE || item.date}</Text>
            </View>
          ))
        ) : (
          <Text style={{ color: "#999", textAlign: "center" }}>No pickups pending</Text>
        )}
      </View>

      {/* Subscription */}
      {subscriptionData && (
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Subscription</Text>
          <View style={styles.subscriptionInfo}>
            <Text style={styles.planName}>{subscriptionData.plan_name}</Text>
            <Text style={styles.planPrice}>₱{subscriptionData.price}/month</Text>
            <TouchableOpacity style={styles.manageButton}>
              <Text style={styles.manageButtonText}>Manage Subscription</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}
    </ScrollView>
  )
}

// Styles remain the same as before
const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#c4a079", padding: 16 },
  header: { flexDirection: "row", justifyContent: "space-between", alignItems: "center", marginBottom: 20, backgroundColor: "#e9e5e0", padding: 16, borderRadius: 12 },
  headerTitle: { fontSize: 24, fontWeight: "bold", color: "#5d4e37" },
  welcomeText: { fontSize: 16, color: "#8b4513", marginTop: 4 },
  profileImage: { width: 40, height: 40, borderRadius: 20 },
  card: { backgroundColor: "#fff8ef", borderRadius: 12, padding: 16, marginBottom: 16, borderWidth: 2, borderColor: "#deb887" },
  cardTitle: { fontSize: 18, fontWeight: "bold", color: "#8b4513", marginBottom: 12 },
  infoRow: { flexDirection: "row", justifyContent: "space-between", marginBottom: 8 },
  infoLabel: { fontSize: 14, fontWeight: "600", color: "#333" },
  infoValue: { fontSize: 14, color: "#5d4e37" },
  orderRow: { flexDirection: "row", justifyContent: "space-between", paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: "#deb887" },
  orderCustomer: { fontSize: 14, fontWeight: "600", color: "#333" },
  orderStatus: { fontSize: 12, color: "#666", marginTop: 4 },
  orderAmount: { fontSize: 14, fontWeight: "bold", color: "#8b4513" },
  pickupRow: { flexDirection: "row", justifyContent: "space-between", paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: "#deb887" },
  pickupItem: { fontSize: 14, fontWeight: "600", color: "#333" },
  pickupQty: { fontSize: 12, color: "#666", marginTop: 4 },
  pickupDate: { fontSize: 12, color: "#999" },
  subscriptionInfo: { alignItems: "center" },
  planName: { fontSize: 18, fontWeight: "bold", color: "#8b4513", marginBottom: 8 },
  planPrice: { fontSize: 16, color: "#5d4e37", marginBottom: 12 },
  manageButton: { backgroundColor: "#deb887", paddingVertical: 10, paddingHorizontal: 20, borderRadius: 8, width: "100%", alignItems: "center" },
  manageButtonText: { color: "#fff", fontWeight: "600", fontSize: 14 },
})
