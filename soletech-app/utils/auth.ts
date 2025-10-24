import AsyncStorage from "@react-native-async-storage/async-storage"

const TOKEN_KEY = "auth_token"
const USER_KEY = "user_data"

export const saveAuthToken = async (token: string) => {
  try {
    await AsyncStorage.setItem(TOKEN_KEY, token)
  } catch (error) {
    console.error("Error saving token:", error)
  }
}

export const getAuthToken = async () => {
  try {
    return await AsyncStorage.getItem(TOKEN_KEY)
  } catch (error) {
    console.error("Error retrieving token:", error)
    return null
  }
}

export const saveUserData = async (userData: any) => {
  try {
    await AsyncStorage.setItem(USER_KEY, JSON.stringify(userData))
  } catch (error) {
    console.error("Error saving user data:", error)
  }
}

export const getUserData = async () => {
  try {
    const data = await AsyncStorage.getItem(USER_KEY)
    return data ? JSON.parse(data) : null
  } catch (error) {
    console.error("Error retrieving user data:", error)
    return null
  }
}

export const clearAuthData = async () => {
  try {
    await AsyncStorage.removeItem(TOKEN_KEY)
    await AsyncStorage.removeItem(USER_KEY)
  } catch (error) {
    console.error("Error clearing auth data:", error)
  }
}

export const isUserLoggedIn = async () => {
  const token = await getAuthToken()
  return !!token
}
