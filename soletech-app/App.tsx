"use client"

import { NavigationContainer } from "@react-navigation/native"
import { createNativeStackNavigator } from "@react-navigation/native-stack"
import { createBottomTabNavigator } from "@react-navigation/bottom-tabs"
import { useState, useEffect } from "react"
import AsyncStorage from "@react-native-async-storage/async-storage"
import { Ionicons } from "@expo/vector-icons"
import { TouchableOpacity } from "react-native"

import LoginScreen from "./screens/LoginScreen"
import BuyerRegisterScreen from "./screens/BuyerRegisterScreen"
import SellerRegisterScreen from "./screens/SellerRegisterScreen"
import DashboardHomeScreen from "./seller_screens/DashboardHomeScreen"
import StatisticsScreen from "./seller_screens/StatisticsScreen"
import InventoryScreen from "./seller_screens/InventoryScreen"
import OrdersScreen from "./seller_screens/OrdersScreen"
import InboxScreen from "./seller_screens/InboxScreen"
import NotificationScreen from "./seller_screens/NotificationScreen"
import DeliveryScreen from "./seller_screens/DeliveryScreen"
import DesignsScreen from "./seller_screens/DesignsScreen"
import MyItemsScreen from "./seller_screens/MyItemsScreen"

const Stack = createNativeStackNavigator()
const Tab = createBottomTabNavigator()

function DashboardTabs({
  userData,
  userRole,
  onLogout
}: {
  userData: any
  userRole: string | null
  onLogout: () => void
}) {
  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        headerShown: true,
        headerRight: () => (
          <TouchableOpacity onPress={onLogout} style={{ marginRight: 15 }}>
            <Ionicons name="log-out-outline" size={24} color="#8b4513" />
          </TouchableOpacity>
        ),
        tabBarIcon: ({ color, size }) => {
          let iconName = "home"
          if (route.name === "Home") iconName = "home"
          else if (route.name === "Statistics") iconName = "bar-chart"
          else if (route.name === "My Items") iconName = "pricetags-outline"
          else if (route.name === "Inventory") iconName = "cube"
          else if (route.name === "Orders") iconName = "list"
          else if (route.name === "Inbox") iconName = "mail"
          else if (route.name === "Notifications") iconName = "notifications"
          else if (route.name === "Delivery") iconName = "car"
          else if (route.name === "Designs") iconName = "image"

          return <Ionicons name={iconName as keyof typeof Ionicons.glyphMap} size={size} color={color} />
        },
        tabBarActiveTintColor: "#cc6d2a",
        tabBarInactiveTintColor: "#8b4513",
        tabBarStyle: {
          backgroundColor: "#e9e5e0",
          borderTopColor: "#deb887",
          borderTopWidth: 1,
        },
      })}
    >
      <Tab.Screen name="Home" component={DashboardHomeScreen} initialParams={{ userData, userRole }} />
      <Tab.Screen name="Statistics" component={StatisticsScreen} />
      <Tab.Screen name="Inventory" component={InventoryScreen} />
      <Tab.Screen name="My Items" component={MyItemsScreen}/>
      <Tab.Screen name="Orders" component={OrdersScreen} />
      <Tab.Screen name="Inbox" component={InboxScreen} />
      <Tab.Screen name="Notifications" component={NotificationScreen} />
      <Tab.Screen name="Delivery" component={DeliveryScreen} />
      <Tab.Screen name="Designs" component={DesignsScreen} />
    </Tab.Navigator>
  )
}

export default function App() {
  const [isLoggedIn, setIsLoggedIn] = useState(false)
  const [userData, setUserData] = useState<any>(null)
  const [userRole, setUserRole] = useState<string | null>(null)
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    const checkSession = async () => {
      try {
        const storedUserData = await AsyncStorage.getItem("userData")
        const storedUserRole = await AsyncStorage.getItem("userRole")

        if (storedUserData && storedUserRole) {
          setUserData(JSON.parse(storedUserData))
          setUserRole(storedUserRole)
          setIsLoggedIn(true)
        }
      } catch (error) {
        console.error("Error checking session:", error)
      } finally {
        setIsLoading(false)
      }
    }

    checkSession()
  }, [])

  const handleLoginSuccess = (user: any, role: string) => {
    setUserData(user)
    setUserRole(role)
    setIsLoggedIn(true)
  }

  const handleLogout = async () => {
    try {
      await AsyncStorage.removeItem("userData")
      await AsyncStorage.removeItem("userRole")
      setUserData(null)
      setUserRole(null)
      setIsLoggedIn(false)
    } catch (error) {
      console.error("Logout failed:", error)
    }
  }

  if (isLoading) return null

  return (
    <NavigationContainer>
      <Stack.Navigator screenOptions={{ headerShown: false }}>
        {!isLoggedIn ? (
          <>
            <Stack.Screen name="Login">
              {(props) => <LoginScreen {...props} onLoginSuccess={handleLoginSuccess} />}
            </Stack.Screen>
            <Stack.Screen name="BuyerRegister" component={BuyerRegisterScreen} />
            <Stack.Screen name="SellerRegister" component={SellerRegisterScreen} />
          </>
        ) : (
          <Stack.Screen name="Dashboard">
            {(props) => (
              <DashboardTabs
                {...props}
                userData={userData}
                userRole={userRole}
                onLogout={handleLogout}
              />
            )}
          </Stack.Screen>
        )}
      </Stack.Navigator>
    </NavigationContainer>
  )
}
